<?php

declare(strict_types=1);

namespace Tilttek\TableSafety;

use DateTimeImmutable;
use Phil\ContentWarnings\Catalogue;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Contract\FeedbackStore;
use Tilttek\TableSafety\Contract\ParticipationStore;
use Tilttek\TableSafety\Contract\SignalObserver;
use Tilttek\TableSafety\Contract\SignalStore;
use Tilttek\TableSafety\Contract\TableStore;
use Tilttek\TableSafety\Exception\NotGameMaster;
use Tilttek\TableSafety\Exception\StaleCheckIn;
use Tilttek\TableSafety\Exception\ToolNotEnabled;
use Tilttek\TableSafety\Feedback\Feedback;
use Tilttek\TableSafety\Feedback\FeedbackSummary;
use Tilttek\TableSafety\Feedback\StarsAndWishes;
use Tilttek\TableSafety\SessionZero\Answers;
use Tilttek\TableSafety\SessionZero\Pact;
use Tilttek\TableSafety\Signal\AlertPage;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\CheckInTally;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;

/**
 * The safety tools of the tables: their settings, the participants' answers before play, the signals during play, the
 * stars and wishes after, the anonymous summaries of each, and the export and erasure of a participant.
 *
 * The application says who the participant is and whether they are the table's game master; the library never stores
 * who raised an anonymous signal, and its summaries never say who gave which answer. The summaries shown to people —
 * the shown agreement, the pact, the stars and wishes — hold answers only in whole groups of a threshold of
 * participants; what protects the table — the lines, veils and consent levels that filter content — applies every
 * answer.
 */
final readonly class TableSafety
{
    /** How many signals a screen reads at most; a check-in's tally counts every answer to it. */
    public const int SIGNALS_LIMIT = 100;

    /** How many of the alerts not seen yet a page of the game master's screen lists. */
    public const int UNACKNOWLEDGED_PAGE = 50;

    public function __construct(
        private Catalogue $catalogue,
        private TableStore $tables,
        private ParticipationStore $participations,
        private SignalStore $signals,
        private FeedbackStore $feedback,
        private ?SignalObserver $observer = null,
        private ?TableSettings $defaults = null,
        private int $feedbackThreshold = FeedbackSummary::DEFAULT_THRESHOLD,
        private int $answersThreshold = RespondentThreshold::DEFAULT,
    ) {
        FeedbackSummary::assertThreshold($feedbackThreshold);
        RespondentThreshold::assert($answersThreshold);
    }

    /**
     * The table's settings, or the defaults for a table that kept none: those given to the constructor, else
     * `TableSettings::defaults()`.
     */
    public function settings(ResourceReference $table): TableSettings
    {
        return $this->tables->settings($table) ?? $this->defaults ?? TableSettings::defaults();
    }

    /**
     * Keeps the table's settings, once their added themes are checked against the catalogue.
     */
    public function configure(ResourceReference $table, TableSettings $settings): void
    {
        new TableThemes($this->catalogue, $settings->customThemes);
        $this->tables->save($table, $settings);
    }

    /**
     * The themes the table answers about: the catalogue's and those it added.
     */
    public function themes(ResourceReference $table): TableThemes
    {
        return new TableThemes($this->catalogue, $this->settings($table)->customThemes);
    }

    /**
     * The participant's answers at the table, empty when they gave none.
     */
    public function participation(ResourceReference $table, ResourceReference $participant, DateTimeImmutable $at): Participation
    {
        return $this->participations->find($table, $participant) ?? Participation::empty($table, $participant, $at);
    }

    public function answerLinesAndVeils(ResourceReference $table, ResourceReference $participant, LinesAndVeils $answers, DateTimeImmutable $at): Participation
    {
        $this->assertUses($table, SafetyTool::LinesAndVeils);
        $participation = $this->participation($table, $participant, $at);
        $this->themes($table)->assertKnown($answers->all(), $participation->linesAndVeils->all());

        return $this->keep($participation->withLinesAndVeils($answers, $at));
    }

    public function answerConsent(ResourceReference $table, ResourceReference $participant, ConsentChecklist $checklist, DateTimeImmutable $at): Participation
    {
        $this->assertUses($table, SafetyTool::ConsentChecklist);
        $participation = $this->participation($table, $participant, $at);
        $this->themes($table)->assertKnown($checklist->all(), $participation->consent->all());

        return $this->keep($participation->withConsent($checklist, $at));
    }

    /**
     * @param array<array-key, mixed> $answers by question key, as the table's session zero accepts them
     */
    public function answerSessionZero(ResourceReference $table, ResourceReference $participant, array $answers, DateTimeImmutable $at): Participation
    {
        $settings = $this->settings($table);

        if (!$settings->uses(SafetyTool::SessionZero)) {
            throw ToolNotEnabled::at(SafetyTool::SessionZero);
        }

        return $this->keep($this->participation($table, $participant, $at)->withSessionZero($settings->sessionZero->answer($answers), $at));
    }

    /**
     * Takes the participant's answers off the table, when they leave it.
     */
    public function leave(ResourceReference $table, ResourceReference $participant): void
    {
        $this->participations->remove($table, $participant);
    }

    /**
     * What the table agreed, without saying who gave it: the most restrictive answer of each theme, from every answer,
     * for what protects the table; and the summary shown to people, in whole groups of the answers threshold given to
     * the constructor, 3 by default, taken in the order the participants first gave a line, a veil or a consent level.
     */
    public function agreement(ResourceReference $table): TableAgreement
    {
        $participations = $this->participations->ofTable($table);
        usort($participations, Participation::inOrderOfAgreement(...));

        return TableAgreement::of($participations, $this->answersThreshold);
    }

    /**
     * The table's pact: its answers to the session zero, without saying who gave which, in whole groups of the answers
     * threshold given to the constructor, 3 by default, taken in the order the participants first answered it.
     */
    public function pact(ResourceReference $table): Pact
    {
        $template = $this->settings($table)->sessionZero;
        $participations = $this->participations->ofTable($table);
        usort($participations, Participation::inOrderOfPact(...));
        $answers = array_map(static fn (Participation $participation): Answers => $participation->sessionZero, $participations);

        return Pact::of($template, $answers, $this->answersThreshold);
    }

    /**
     * Raises a signal at the table: anonymous unless the table chose named signals, seen by whom the table's settings
     * say. Only the game master asks for a check-in. An answer names the check-in its form showed, `$checkIn`, and is
     * refused unless that one is still the table's last: an answer from a form shown before the game master asked
     * again never counts for the new check-in.
     *
     * `$namedTo` is whom the participant was told their name would be shown to, null for nobody: when the settings changed
     * since, a name that would go further than announced is left out, and the signal is raised all the same.
     */
    public function raise(ResourceReference $table, ResourceReference $participant, SignalKind $kind, bool $gameMaster, DateTimeImmutable $at, ?string $checkIn = null, ?Audience $namedTo = Audience::Table): Signal
    {
        $settings = $this->settings($table);

        if (!$settings->uses($kind->tool())) {
            throw ToolNotEnabled::at($kind->tool());
        }

        if ($kind->isGameMasters() && !$gameMaster) {
            throw NotGameMaster::for($kind);
        }

        $answered = $kind->isAnswer() ? $this->answered($table, $checkIn) : null;
        $audience = $settings->audienceOf($kind);
        $named = $settings->names($kind) && \in_array($namedTo, [Audience::Table, $audience], true);
        $signal = new Signal(Signal::newId(), $table, $kind, $audience, $at, $named ? $participant : null, checkIn: $answered);
        $this->signals->add($signal);
        $this->observer?->raised($signal);

        return $signal;
    }

    /**
     * The game master marks a signal as seen; false when the table has no such signal or it was already seen.
     */
    public function acknowledge(ResourceReference $table, string $id, DateTimeImmutable $at): bool
    {
        $signal = $this->signals->acknowledge($table, $id, $at);

        if (!$signal instanceof Signal) {
            return false;
        }

        $this->observer?->acknowledged($signal);

        return true;
    }

    /**
     * The table's last signals, or those after a moment, in the order they were raised: all of them for the game
     * master, those the whole table sees for the others — the last ones of these, so that a discreet signal never
     * pushes one of them out of a participant's screen.
     *
     * @return list<Signal>
     */
    public function signals(ResourceReference $table, bool $gameMaster, ?DateTimeImmutable $after = null): array
    {
        return $this->signals->recent($table, $after, self::SIGNALS_LIMIT, $gameMaster ? null : Audience::Table);
    }

    /**
     * For the game master: a page of the table's alerts they have not seen yet, oldest first, after the last alert of the
     * page before, `$after`. However many signals follow an alert, it stays here until it is seen.
     */
    public function unacknowledged(ResourceReference $table, ?string $after = null): AlertPage
    {
        $alerts = $this->signals->unacknowledged($table, self::UNACKNOWLEDGED_PAGE + 1, $after);
        $page = \array_slice($alerts, 0, self::UNACKNOWLEDGED_PAGE);

        return new AlertPage($page, \count($alerts) === self::UNACKNOWLEDGED_PAGE + 1 ? $page[self::UNACKNOWLEDGED_PAGE - 1]->id : null);
    }

    /**
     * For the game master: how many of the table's alerts they have not seen yet.
     */
    public function countUnacknowledged(ResourceReference $table): int
    {
        return $this->signals->countUnacknowledged($table);
    }

    /**
     * The table's last check-in, without its answers: whether one is open; null when the game master never asked.
     */
    public function lastCheckIn(ResourceReference $table): ?Signal
    {
        return $this->signals->lastCheckIn($table);
    }

    /**
     * The answers to the table's last check-in, counted where they are kept: every one that names it, however many
     * signals followed, and none of an earlier check-in.
     */
    public function checkIn(ResourceReference $table): CheckInTally
    {
        $checkIn = $this->signals->lastCheckIn($table);

        return CheckInTally::counted($checkIn, $checkIn instanceof Signal ? $this->signals->countAnswers($table, $checkIn->id) : []);
    }

    /**
     * Keeps the participant's stars and wishes for the session. A participant who changes them, or takes them back by
     * giving none, keeps the place of their first ones; empty ones from a participant who gave none before take no
     * place and are not kept.
     */
    public function giveFeedback(ResourceReference $table, string $session, ResourceReference $participant, StarsAndWishes $starsAndWishes, DateTimeImmutable $at): Feedback
    {
        $this->assertUses($table, SafetyTool::StarsAndWishes);
        $previous = array_find($this->feedback->ofSession($table, $session), static fn (Feedback $given): bool => $given->participant->equals($participant));
        $feedback = new Feedback($table, $session, $participant, $starsAndWishes, $at, $previous?->firstGivenAt, $previous?->place);

        if ($previous instanceof Feedback || !$starsAndWishes->isEmpty()) {
            $this->feedback->save($feedback);
        }

        return $feedback;
    }

    /**
     * The session's stars and wishes, without saying who gave which: the participants taken in the order of their first
     * ones, in whole groups of the feedback threshold given to the constructor, 3 by default. A group is held only while
     * none of its participants took theirs back, so that a change or a withdrawal never shows the stars and wishes of a
     * participant still waiting for their group.
     */
    public function feedback(ResourceReference $table, string $session): FeedbackSummary
    {
        Feedback::assertSession($session);

        $given = $this->feedback->ofSession($table, $session);
        usort($given, Feedback::inOrderOfFirstAnswer(...));

        return FeedbackSummary::inPlaces(array_map(static fn (Feedback $feedback): StarsAndWishes => $feedback->starsAndWishes, $given), $this->feedbackThreshold);
    }

    /**
     * Everything kept about the participant: their answers at each table — with the wording of the questions the game
     * master wrote, as they were asked —, the named signals they raised and their stars and wishes.
     *
     * @return array{participations: list<array{table: string, lines_and_veils: array<string, string>, consent: array<string, string>, session_zero: array<string, string|list<string>>, session_zero_questions: array<string, array{prompt: string, options: array<array-key, string>}>, first_answered_at: string, updated_at: string}>, signals: list<array{id: string, table: string, kind: string, audience: string, raised_at: string, raised_by: ?string, acknowledged_at: ?string, check_in: ?string}>, feedback: list<array{table: string, session: string, stars: list<string>, wishes: list<string>, first_given_at: string, given_at: string}>}
     */
    public function export(ResourceReference $participant): array
    {
        return [
            'participations' => array_map(static fn (Participation $participation): array => [
                'table' => $participation->table->toString(),
                'lines_and_veils' => $participation->linesAndVeils->toArray(),
                'consent' => $participation->consent->toArray(),
                'session_zero' => $participation->sessionZero->toArray(),
                'session_zero_questions' => $participation->sessionZero->asked(),
                'first_answered_at' => $participation->firstAnsweredAt->format(\DATE_ATOM),
                'updated_at' => $participation->updatedAt->format(\DATE_ATOM),
            ], $this->participations->ofParticipant($participant)),
            'signals' => array_map(static fn (Signal $signal): array => $signal->toArray(), $this->signals->ofParticipant($participant)),
            'feedback' => array_map(static fn (Feedback $feedback): array => [
                'table' => $feedback->table->toString(),
                'session' => $feedback->session,
                ...$feedback->starsAndWishes->toArray(),
                'first_given_at' => $feedback->firstGivenAt->format(\DATE_ATOM),
                'given_at' => $feedback->givenAt->format(\DATE_ATOM),
            ], $this->feedback->ofParticipant($participant)),
        ];
    }

    /**
     * Deletes the participant's answers and stars and wishes, and takes their name off the signals they raised.
     * Running it again on an erased participant changes nothing.
     */
    public function erase(ResourceReference $participant): void
    {
        $this->participations->eraseParticipant($participant);
        $this->feedback->eraseParticipant($participant);
        $this->signals->forgetParticipant($participant);
    }

    /**
     * The identifier of the check-in an answer counts for: the one its form showed, while it is the table's last.
     */
    private function answered(ResourceReference $table, ?string $checkIn): string
    {
        $last = $this->signals->lastCheckIn($table);

        if (null === $checkIn || $last?->id !== $checkIn) {
            throw StaleCheckIn::answered($checkIn);
        }

        return $checkIn;
    }

    private function assertUses(ResourceReference $table, SafetyTool $tool): void
    {
        if (!$this->settings($table)->uses($tool)) {
            throw ToolNotEnabled::at($tool);
        }
    }

    private function keep(Participation $participation): Participation
    {
        if ($participation->isEmpty()) {
            $this->participations->remove($participation->table, $participation->participant);
        } else {
            $this->participations->save($participation);
        }

        return $participation;
    }
}

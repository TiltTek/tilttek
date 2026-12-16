<?php

declare(strict_types=1);

namespace Tilttek\Quests;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Quests\Contract\TeamMembership;
use Tilttek\Quests\Draw\DrawnQuests;
use Tilttek\Quests\Duel\Duel;
use Tilttek\Quests\Exception\QuestRefused;
use Tilttek\Quests\Exception\UnknownQuest;
use Tilttek\Quests\Gathering\Answer;
use Tilttek\Quests\Gathering\Gathering;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\Progress\QuestProgress;
use Tilttek\Quests\Schedule\Occurrence;

/**
 * The quests as the members see and decide them: a member accepts a quest — under a team they belong to, for a team
 * quest, as the `TeamMembership` the application gives tells — or abandons it; reads where each quest stands for them and the quests they accomplished; and an account's data is
 * exported and erased.
 *
 * ```php
 * $quests->accept($member, 'winter-reading');
 * $quests->status($member, 'winter-reading')->progress->done(); // 2
 * ```
 *
 * Duels are sent and answered through `Duels`. Without a `TeamMembership`, no member belongs to any team and every
 * team quest is refused. A quest of a pool is seen and accepted only on the days it is drawn for the member; on the
 * others it is closed to them, and the board leaves it out.
 */
final readonly class Quests
{
    public const int MAX_INVITEES = 100;

    public function __construct(
        private Evaluator $evaluator,
        private ClockInterface $clock,
        private TeamMembership $teams = new NoTeamMembership(),
    ) {
    }

    public function catalog(): Catalog
    {
        return $this->evaluator->catalog;
    }

    /**
     * The member accepts the quest, from now on — or takes up again a quest followed automatically they abandoned, or
     * starts over a quest whose time limit ran out. Accepting a quest followed already returns the member's enrolment
     * as it is. A team quest that starts together is joined this way only once it started.
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest is a duel, closed, not drawn for the member today, locked, accomplished
     *                      already in this occurrence, a team
     *                      quest without a team, under a team the member does not belong to — as `TeamMembership`
     *                      tells — or under another team than the one the member follows it with, another quest
     *                      with a team, or a team quest that starts together before it started
     */
    public function accept(ResourceReference $member, string $code, ?ResourceReference $team = null): Enrolment
    {
        $quest = $this->evaluator->catalog->get($code);
        $this->refuseDuel($quest);

        $subject = $this->subject($quest, $member, $team);
        $this->refuseOutsider($member, $team);
        $occurrence = $this->open($quest);
        $this->refuseUndrawn($quest, $member);
        $this->refuseCompleted($quest, $occurrence, $subject);

        if (!$this->evaluator->chain($quest, $subject) instanceof Window) {
            throw QuestRefused::because(\sprintf('"%s" opens once "%s" is accomplished.', $code, $quest->after ?? ''));
        }

        if ($quest->together && !$this->evaluator->startedAt($quest, $subject) instanceof DateTimeImmutable) {
            throw QuestRefused::because(\sprintf('"%s" starts together: its leader invites the team, and it starts once every invitee has answered.', $code));
        }

        $enrolment = $this->evaluator->enrolments->find($code, $member);

        if ($enrolment instanceof Enrolment && !$enrolment->isAbandoned() && !$enrolment->hasExpired($quest, $this->clock->now())) {
            if ($team instanceof ResourceReference && !$enrolment->isUnder($team)) {
                throw QuestRefused::because(\sprintf('The member follows "%s" with another team; they abandon it before joining another.', $code));
            }

            return $enrolment;
        }

        $enrolment = new Enrolment($code, $member, $this->clock->now(), $team);
        $this->evaluator->enrolments->save($enrolment);

        return $enrolment;
    }

    /**
     * The member abandons the quest: their activity from now on no longer counts for it. Abandoning it again returns
     * the enrolment as it is.
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest is a duel, closed, not drawn for the member today, accomplished in this
     *                      occurrence, or never accepted
     */
    public function abandon(ResourceReference $member, string $code): Enrolment
    {
        $quest = $this->evaluator->catalog->get($code);
        $this->refuseDuel($quest);
        $occurrence = $this->open($quest);
        $this->refuseUndrawn($quest, $member);
        $subject = $this->evaluator->subjectOf($quest, $member);

        if ($subject instanceof ResourceReference) {
            $this->refuseCompleted($quest, $occurrence, $subject);
        }

        $enrolment = $this->evaluator->enrolments->find($code, $member);

        if (true === $enrolment?->isAbandoned()) {
            return $enrolment;
        }

        if (!$enrolment instanceof Enrolment && $quest->needsAcceptance()) {
            throw QuestRefused::because(\sprintf('The member does not follow "%s".', $code));
        }

        $now = $this->clock->now();
        $abandoned = ($enrolment ?? new Enrolment($code, $member, $now))->abandon($now);
        $this->evaluator->enrolments->save($abandoned);

        return $abandoned;
    }

    /**
     * The leader invites members of their team to a team quest that starts together, and accepts it themselves by
     * inviting; inviting again adds members, the answers given kept. The quest starts as soon as every invitee has
     * answered — at once, when the leader invites nobody else.
     *
     * @param list<ResourceReference> $members 0 to 100 members of the team
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest does not start together, is closed or locked, the team holds the leader or an
     *                      invitee not, another member leads the team's gathering, the quest started for the team, or
     *                      an invitee is invited under another team or follows the quest already
     */
    public function invite(ResourceReference $leader, string $code, ResourceReference $team, array $members): Gathering
    {
        $quest = $this->gathered($code);

        if (\count($members) > self::MAX_INVITEES) {
            throw QuestRefused::because(\sprintf('A leader invites at most %d members at once; %d is too many.', self::MAX_INVITEES, \count($members)));
        }

        $this->refuseOutsider($leader, $team);
        $occurrence = $this->open($quest);
        $this->refuseCompleted($quest, $occurrence, $team);

        if (!$this->evaluator->chain($quest, $team) instanceof Window) {
            throw QuestRefused::because(\sprintf('"%s" opens once "%s" is accomplished.', $code, $quest->after ?? ''));
        }

        $gathering = $this->gathering($code, $team);

        if ($gathering->isStarted()) {
            throw QuestRefused::because(\sprintf('"%s" started for the team "%s": its members join it by accepting it.', $code, $team->toString()));
        }

        $leads = $gathering->leader();

        if ($leads instanceof ResourceReference && !$leads->equals($leader)) {
            throw QuestRefused::because(\sprintf('Another member leads the team "%s" to "%s".', $team->toString(), $code));
        }

        $now = $this->clock->now();
        $invitations = [new Invitation($code, $team, $leader, $now, true, Answer::Accepted, $now)];

        foreach ($members as $member) {
            $this->refuseOutsider($member, $team);
            $invitations[] = new Invitation($code, $team, $member, $now);
        }

        // Every invitation is checked before any is kept: a refusal leaves the gathering as it was.
        foreach (array_filter(array_map(fn (Invitation $invitation): ?Invitation => $this->invitation($quest, $invitation), $invitations)) as $invitation) {
            $this->evaluator->invitations->save($invitation);
        }

        return $this->startIfAnswered($quest, $team);
    }

    /**
     * The invitee answers their invitation, once. Accepting after the quest started joins it from now on; accepting
     * a gathering left without a leader takes the lead.
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest does not start together, is closed, the member is not invited or answered
     *                      already, or accepts without belonging to the team any longer
     */
    public function respond(ResourceReference $member, string $code, bool $accept): Gathering
    {
        $quest = $this->gathered($code);
        $this->open($quest);
        $invitation = $this->evaluator->invitations->find($code, $member);

        if (!$invitation instanceof Invitation || $invitation->isAnswered()) {
            throw QuestRefused::because(\sprintf('The member has no invitation to "%s" waiting for an answer.', $code));
        }

        if ($accept) {
            $this->refuseOutsider($member, $invitation->team);
        }

        $now = $this->clock->now();
        $answered = $invitation->answer($accept ? Answer::Accepted : Answer::Declined, $now);

        if ($accept && !$this->gathering($code, $invitation->team)->leader() instanceof ResourceReference) {
            $answered = $answered->withLead(true);
        }

        $this->evaluator->invitations->save($answered);

        if ($accept && $this->evaluator->startedAt($quest, $invitation->team) instanceof DateTimeImmutable) {
            $this->evaluator->enrolments->save(new Enrolment($code, $member, $now, $invitation->team));
        }

        return $this->startIfAnswered($quest, $invitation->team);
    }

    /**
     * The leader starts the quest for the team without waiting for the other answers: the members who accepted follow
     * it from now on, and an invitee who accepts later joins it then.
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest does not start together, is closed, the member leads no gathering of it or
     *                      no longer belongs to the team, or it started already
     */
    public function start(ResourceReference $leader, string $code): Gathering
    {
        $quest = $this->gathered($code);
        $this->open($quest);
        $invitation = $this->evaluator->invitations->find($code, $leader);

        if (!$invitation instanceof Invitation || !$invitation->leads) {
            throw QuestRefused::because(\sprintf('The member leads no team to "%s".', $code));
        }

        $this->refuseOutsider($leader, $invitation->team);

        if ($this->evaluator->startedAt($quest, $invitation->team) instanceof DateTimeImmutable) {
            throw QuestRefused::because(\sprintf('"%s" started for the team "%s" already.', $code, $invitation->team->toString()));
        }

        $this->begin($quest, $invitation->team);

        return $this->gathering($code, $invitation->team);
    }

    /**
     * The leader hands the lead of the team's gathering to an invitee of the team who accepted, before the quest
     * starts: the new leader invites and may start it early, the former one stays an invitee who accepted.
     *
     * @throws UnknownQuest
     * @throws QuestRefused when the quest does not start together, is closed, the member leads no gathering of it or
     *                      left the team, it started already, or the other member did not accept an invitation of the
     *                      team or left it
     */
    public function handOver(ResourceReference $leader, string $code, ResourceReference $member): Gathering
    {
        $quest = $this->gathered($code);
        $this->open($quest);
        $invitation = $this->evaluator->invitations->find($code, $leader);

        if (!$invitation instanceof Invitation || !$invitation->leads) {
            throw QuestRefused::because(\sprintf('The member leads no team to "%s".', $code));
        }

        $this->refuseOutsider($leader, $invitation->team);

        if ($this->evaluator->startedAt($quest, $invitation->team) instanceof DateTimeImmutable) {
            throw QuestRefused::because(\sprintf('"%s" started for the team "%s" already.', $code, $invitation->team->toString()));
        }

        $successor = $this->evaluator->invitations->find($code, $member);

        if (!$successor instanceof Invitation || !$successor->team->equals($invitation->team) || !$successor->isAccepted() || $successor->leads) {
            throw QuestRefused::because(\sprintf('The lead of "%s" goes to another member of the team who accepted it.', $code));
        }

        $this->refuseOutsider($member, $invitation->team);
        // The former leader steps down first: the gathering never has two leaders.
        $this->evaluator->invitations->save($invitation->withLead(false));
        $this->evaluator->invitations->save($successor->withLead(true));

        return $this->gathering($code, $invitation->team);
    }

    /**
     * The team's gathering for a quest: its invitations and when the quest started for it.
     *
     * @throws UnknownQuest
     */
    public function gathering(string $code, ResourceReference $team): Gathering
    {
        $quest = $this->evaluator->catalog->get($code);

        return new Gathering($code, $team, $this->evaluator->invitations->ofTeam($code, $team), $this->evaluator->startedAt($quest, $team));
    }

    /**
     * Where the quest stands for the member, with the progress of its subject.
     *
     * @throws UnknownQuest
     */
    public function status(ResourceReference $member, string $code): QuestStatus
    {
        return $this->statusOf($member, $this->evaluator->catalog->get($code));
    }

    /**
     * Where every quest but the duels and the quests of a pool not drawn for the member today stands for them, by
     * code.
     *
     * @return list<QuestStatus>
     */
    public function board(ResourceReference $member): array
    {
        $statuses = [];
        $now = $this->clock->now();

        foreach ($this->evaluator->catalog->all() as $quest) {
            if (QuestKind::Duel !== $quest->kind && $this->evaluator->drawn($quest, $member, $now)) {
                $statuses[] = $this->statusOf($member, $quest);
            }
        }

        return $statuses;
    }

    /**
     * The member's quests of the day from a pool, until the club's next rollover; none without a draw.
     */
    public function drawnToday(ResourceReference $member, string $pool): ?DrawnQuests
    {
        return $this->evaluator->draw?->draw($this->evaluator->catalog, $pool, $member, $this->clock->now());
    }

    /**
     * The quests a member — or a team, or the community — accomplished, by moment.
     *
     * @return list<Completion>
     */
    public function completions(ResourceReference $subject): array
    {
        return $this->evaluator->completions->ofSubject($subject);
    }

    /**
     * What the quests keep of a member, for an access request: their contributions, enrolments, completions, duels and
     * invitations.
     *
     * @return array{contributions: list<Contribution>, enrolments: list<Enrolment>, completions: list<Completion>, duels: list<Duel>, invitations: list<Invitation>}
     */
    public function export(ResourceReference $member): array
    {
        return [
            'contributions' => $this->evaluator->contributions->ofMember($member),
            'enrolments' => $this->evaluator->enrolments->ofMember($member),
            'completions' => $this->evaluator->completions->ofSubject($member),
            'duels' => $this->evaluator->duels->ofMember($member),
            'invitations' => $this->evaluator->invitations->ofMember($member),
        ];
    }

    /**
     * Erases a member: their contributions, enrolments, the quests they accomplished themselves, their duels and their
     * invitations. What a team or the community accomplished stays, its rewards given; the lead of a gathering they led
     * passes to the invitee who accepted first — or, when none did, to the next who accepts —, so that it can still be
     * started early.
     */
    public function erase(ResourceReference $member): Erasure
    {
        $invitations = $this->evaluator->invitations->ofMember($member);

        $erasure = new Erasure(
            $this->evaluator->contributions->eraseMember($member),
            $this->evaluator->enrolments->eraseMember($member),
            $this->evaluator->completions->eraseSubject($member),
            $this->evaluator->duels->eraseMember($member),
            $this->evaluator->invitations->eraseMember($member),
        );

        foreach ($invitations as $invitation) {
            $this->passLead($invitation->quest, $invitation->team);
        }

        return $erasure;
    }

    private function statusOf(ResourceReference $member, Quest $quest): QuestStatus
    {
        $now = $this->clock->now();

        if (!$this->evaluator->drawn($quest, $member, $now)) {
            return new QuestStatus($quest, QuestState::Closed, QuestProgress::none($quest));
        }

        $occurrence = $quest->schedule->occurrenceAt($now);

        $enrolment = $this->evaluator->enrolments->find($quest->code, $member);
        $subject = $this->evaluator->subjectOf($quest, $member);
        $team = QuestKind::Team === $quest->kind ? $subject : null;

        if (!$subject instanceof ResourceReference) {
            $invitation = $quest->together ? $this->evaluator->invitations->find($quest->code, $member) : null;
            $state = match (true) {
                !$occurrence instanceof Occurrence => QuestState::Closed,
                $invitation instanceof Invitation && !$this->evaluator->startedAt($quest, $invitation->team) instanceof DateTimeImmutable => QuestState::Gathering,
                default => QuestState::Available,
            };

            return new QuestStatus($quest, $state, QuestProgress::none($quest), $occurrence, null, $invitation?->team);
        }

        $completion = $occurrence instanceof Occurrence
            ? $this->evaluator->completions->find($quest->code, $occurrence->code, $subject)
            : $this->evaluator->completions->latest($quest->code, $subject);

        if ($completion instanceof Completion) {
            return new QuestStatus($quest, QuestState::Completed, $this->evaluator->progress($quest, $subject, $occurrence?->window() ?? new Window()), $occurrence, $completion, $team);
        }

        $chain = $this->evaluator->chain($quest, $subject);

        if (!$occurrence instanceof Occurrence || !$chain instanceof Window) {
            return new QuestStatus($quest, $occurrence instanceof Occurrence ? QuestState::Locked : QuestState::Closed, QuestProgress::none($quest), $occurrence, null, $team);
        }

        $state = match (true) {
            true === $enrolment?->isAbandoned() => QuestState::Abandoned,
            true === $enrolment?->hasExpired($quest, $now) => QuestState::Expired,
            $quest->needsAcceptance() && !$enrolment instanceof Enrolment => QuestState::Available,
            default => QuestState::UnderWay,
        };

        return new QuestStatus($quest, $state, $this->evaluator->progress($quest, $subject, $occurrence->window()->intersect($chain)), $occurrence, null, $team);
    }

    /**
     * The subject the member's acceptance is about: their team for a team quest — which a team quest needs, and no
     * other quest takes —, the community, or the member.
     */
    private function subject(Quest $quest, ResourceReference $member, ?ResourceReference $team): ResourceReference
    {
        if ((QuestKind::Team === $quest->kind) !== $team instanceof ResourceReference) {
            throw QuestRefused::because(\sprintf('A team quest is joined under a team, and only a team quest; "%s" is a %s quest.', $quest->code, $quest->kind->value));
        }

        return $team ?? (QuestKind::Community === $quest->kind ? Completion::community($quest->code) : $member);
    }

    private function refuseOutsider(ResourceReference $member, ?ResourceReference $team): void
    {
        if ($team instanceof ResourceReference && !$this->teams->isMember($member, $team)) {
            throw QuestRefused::because(\sprintf('The member does not belong to the team "%s"; a team quest is joined under a team of the member\'s.', $team->toString()));
        }
    }

    private function refuseUndrawn(Quest $quest, ResourceReference $member): void
    {
        if (!$this->evaluator->drawn($quest, $member, $this->clock->now())) {
            throw QuestRefused::because(\sprintf('"%s" is not among the member\'s quests of the day.', $quest->code));
        }
    }

    private function refuseDuel(Quest $quest): void
    {
        if (QuestKind::Duel === $quest->kind) {
            throw QuestRefused::because(\sprintf('"%s" is a duel: a member challenges another to it.', $quest->code));
        }
    }

    private function open(Quest $quest): Occurrence
    {
        return $quest->schedule->occurrenceAt($this->clock->now()) ?? throw QuestRefused::because(\sprintf('"%s" is closed.', $quest->code));
    }

    private function refuseCompleted(Quest $quest, Occurrence $occurrence, ResourceReference $subject): void
    {
        if ($this->evaluator->completions->find($quest->code, $occurrence->code, $subject) instanceof Completion) {
            throw QuestRefused::because(\sprintf('"%s" is accomplished already.', $quest->code));
        }
    }

    private function gathered(string $code): Quest
    {
        $quest = $this->evaluator->catalog->get($code);

        if (!$quest->together) {
            throw QuestRefused::because(\sprintf('"%s" does not start together: its members accept it each on their own.', $code));
        }

        return $quest;
    }

    /**
     * The invitation to keep: a new one, or the inviter's as leader; null for an invitee invited already, who keeps
     * theirs and their answer.
     */
    private function invitation(Quest $quest, Invitation $invitation): ?Invitation
    {
        $held = $this->evaluator->invitations->find($quest->code, $invitation->member);

        if ($held instanceof Invitation && !$held->team->equals($invitation->team)) {
            throw QuestRefused::because(\sprintf('The member "%s" is invited to "%s" under another team.', $invitation->member->toString(), $quest->code));
        }

        if ($this->evaluator->enrolments->find($quest->code, $invitation->member) instanceof Enrolment) {
            throw QuestRefused::because(\sprintf('The member "%s" follows "%s" already.', $invitation->member->toString(), $quest->code));
        }

        return !$held instanceof Invitation || ($invitation->leads && !$held->leads) ? $invitation : null;
    }

    /**
     * Gives the lead of a gathering left without a leader to the invitee who accepted first, ties by reference; a
     * gathering that has one keeps it.
     */
    private function passLead(string $quest, ResourceReference $team): void
    {
        $accepted = array_filter($this->evaluator->invitations->ofTeam($quest, $team), static fn (Invitation $invitation): bool => $invitation->isAccepted());

        if ([] === $accepted || array_any($accepted, static fn (Invitation $invitation): bool => $invitation->leads)) {
            return;
        }

        usort($accepted, static fn (Invitation $a, Invitation $b): int => [$a->answeredAt, $a->member->toString()] <=> [$b->answeredAt, $b->member->toString()]);
        $this->evaluator->invitations->save($accepted[0]->withLead(true));
    }

    private function startIfAnswered(Quest $quest, ResourceReference $team): Gathering
    {
        $gathering = $this->gathering($quest->code, $team);

        if ($gathering->isStarted() || [] !== $gathering->pending()) {
            return $gathering;
        }

        $this->begin($quest, $team);

        return $this->gathering($quest->code, $team);
    }

    /**
     * Starts the quest for the team now: each invitee who accepted and still belongs to the team follows it from this
     * moment. An acceptance outlived by the membership is left as it is, and the enrolments already made are kept.
     */
    private function begin(Quest $quest, ResourceReference $team): void
    {
        $now = $this->clock->now();

        foreach ($this->evaluator->invitations->ofTeam($quest->code, $team) as $invitation) {
            if ($invitation->isAccepted() && $this->teams->isMember($invitation->member, $team)) {
                $this->evaluator->enrolments->save(new Enrolment($quest->code, $invitation->member, $now, $team));
            }
        }
    }
}

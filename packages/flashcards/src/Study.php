<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use DateTimeImmutable;
use Phil\SpacedRepetition\Card;
use Phil\SpacedRepetition\CardState;
use Phil\SpacedRepetition\Rating;
use Phil\SpacedRepetition\ReviewOutcome;
use Phil\SpacedRepetition\ReviewQueue;
use Phil\SpacedRepetition\Scheduler;
use Tilttek\Flashcards\Exception\StudyRefused;
use Tilttek\Flashcards\Exception\UnknownFlashcard;

/**
 * A learner's study of a deck, on the schedules of `phil/spaced-repetition`: the session of what is due, the answer
 * given to a card, the wait each answer would give, a card sent back to new.
 *
 * The schedules belong to the application, one per learner and card, under the card's identifier: the study reads
 * them and gives new ones, and keeps nothing between two calls, safe in a long-running worker.
 */
final readonly class Study
{
    /** The most schedules one session reads. */
    public const int MAX_SCHEDULES = 100_000;

    /** The highest limit of reviews or new cards in one session. */
    public const int MAX_LIMIT = Deck::MAX_CARDS;

    private ReviewQueue $queue;

    public function __construct(
        private Scheduler $scheduler = new Scheduler(),
    ) {
        $this->queue = new ReviewQueue($scheduler, Deck::MAX_CARDS);
    }

    /**
     * The cards of a deck to show at `$now`. A card without a schedule is new; a schedule of a card the deck no longer
     * holds is left out.
     *
     * @param iterable<Card> $schedules   the learner's schedules of this deck's cards
     * @param int            $reviewLimit the most due reviews in the session, from 0 to `MAX_LIMIT`
     * @param int            $newLimit    the most new cards in the session, from 0 to `MAX_LIMIT`
     *
     * @throws StudyRefused when a limit is out of bounds, a card has two schedules, or beyond `MAX_SCHEDULES`
     */
    public function session(Deck $deck, iterable $schedules, DateTimeImmutable $now, int $reviewLimit = 200, int $newLimit = 20): StudySession
    {
        if ($reviewLimit < 0 || $reviewLimit > self::MAX_LIMIT || $newLimit < 0 || $newLimit > self::MAX_LIMIT) {
            throw StudyRefused::because(\sprintf('The limits of a session are from 0 to %d.', self::MAX_LIMIT));
        }

        $known = [];
        $seen = [];
        $read = 0;

        foreach ($schedules as $schedule) {
            if (++$read > self::MAX_SCHEDULES) {
                throw StudyRefused::because(\sprintf('A session reads at most %d schedules.', self::MAX_SCHEDULES));
            }

            if (isset($seen[$schedule->id])) {
                throw StudyRefused::because(\sprintf('The card "%s" has two schedules.', $schedule->id));
            }

            $seen[$schedule->id] = true;

            if ($deck->has($schedule->id)) {
                $known[$schedule->id] = $schedule;
            }
        }

        $cards = [];
        $due = 0;
        $unseen = 0;

        foreach ($deck->cards as $flashcard) {
            $card = $known[$flashcard->id] ?? Card::new($flashcard->id, $now);
            $cards[] = $card;

            if (CardState::New === $card->state) {
                ++$unseen;
            } elseif ($card->isDue($now)) {
                ++$due;
            }
        }

        $items = [];

        foreach ($this->queue->due($cards, $now, $reviewLimit, $newLimit) as $card) {
            $items[] = new StudyItem($deck->get($card->id), $card);
        }

        return new StudySession($items, $due, $unseen);
    }

    /**
     * The card's new schedule and the log of the review, once the learner answered `$rating` at `$now`; both are the
     * application's to keep.
     *
     * @param ?int $durationMs how long the learner took, kept in the log
     */
    public function answer(StudyItem $item, Rating $rating, DateTimeImmutable $now, ?int $durationMs = null): ReviewOutcome
    {
        return $this->scheduler->review($item->schedule, $rating, $now, $durationMs);
    }

    /**
     * The wait in seconds each answer would give at `$now`, keyed by the value of the rating from Again to Easy: what
     * the buttons of a review screen show, « 1 min », « 10 min », « 2 days ».
     *
     * @return array<int, int>
     */
    public function waits(StudyItem $item, DateTimeImmutable $now): array
    {
        return array_map(static fn (ReviewOutcome $outcome): int => $outcome->waitSeconds(), $this->scheduler->preview($item->schedule, $now));
    }

    /**
     * The schedules of the cards that changed, back to new at `$now`, their counts kept: what an application stores
     * again once `DeckChanges` names cards that teach something else.
     *
     * @param iterable<Card> $schedules
     * @param list<string>   $changed   the identifiers of the cards that changed
     *
     * @return list<Card> the schedules of the changed cards only
     */
    public function forget(iterable $schedules, array $changed, DateTimeImmutable $now): array
    {
        $changed = array_fill_keys($changed, true);
        $forgotten = [];

        foreach ($schedules as $schedule) {
            if (isset($changed[$schedule->id])) {
                $forgotten[] = $this->scheduler->forget($schedule, $now);
            }
        }

        return $forgotten;
    }

    /**
     * The item of one card of a deck, to answer it outside a session: from its schedule, or new.
     *
     * @throws UnknownFlashcard
     * @throws StudyRefused     when the schedule is another card's
     */
    public function item(Deck $deck, string $id, ?Card $schedule, DateTimeImmutable $now): StudyItem
    {
        $flashcard = $deck->get($id);

        if ($schedule instanceof Card && $schedule->id !== $id) {
            throw StudyRefused::because(\sprintf('The schedule "%s" is not the card "%s".', $schedule->id, $id));
        }

        return new StudyItem($flashcard, $schedule ?? Card::new($id, $now));
    }
}

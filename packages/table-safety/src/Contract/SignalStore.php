<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Contract;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;

/**
 * Where the signals raised at each table are kept.
 */
interface SignalStore
{
    public function add(Signal $signal): void;

    /**
     * Marks the table's signal as seen by the game master, and returns it; null when the table has no such signal or it
     * was already seen.
     */
    public function acknowledge(ResourceReference $table, string $id, DateTimeImmutable $at): ?Signal;

    /**
     * The table's signals raised after a moment, or the last ones without it, in the order they were raised: at most
     * `$limit`, for a screen. With an audience, only its signals, left out before the limit is applied: the signals a
     * viewer does not see never push theirs out of the window.
     *
     * @param positive-int $limit
     *
     * @return list<Signal>
     */
    public function recent(ResourceReference $table, ?DateTimeImmutable $after = null, int $limit = 100, ?Audience $audience = null): array;

    /**
     * The table's alerts the game master has not seen yet — the signals of `SignalKind::alerts()` —, oldest first:
     * `$limit` of them, however many signals followed them, after the signal `$after`, seen or not — or from the first
     * when the table has no such signal.
     *
     * @param positive-int $limit
     *
     * @return list<Signal>
     */
    public function unacknowledged(ResourceReference $table, int $limit, ?string $after = null): array;

    /**
     * How many of the table's alerts the game master has not seen yet.
     */
    public function countUnacknowledged(ResourceReference $table): int;

    /**
     * The table's last check-in, without its answers; null when the table has none.
     */
    public function lastCheckIn(ResourceReference $table): ?Signal;

    /**
     * How many answers of each kind name the table's check-in, by the value of their kind, counted where they are kept:
     * a kind nobody answered may be left out. However many answers there are, none is read.
     *
     * @return array<string, int>
     */
    public function countAnswers(ResourceReference $table, string $checkIn): array;

    /**
     * @return list<Signal> the named signals the participant raised, at every table
     */
    public function ofParticipant(ResourceReference $participant): array;

    /**
     * Takes the participant's name off the named signals they raised, which stay at their table as anonymous ones; the
     * number changed.
     */
    public function forgetParticipant(ResourceReference $participant): int;

    /**
     * Deletes the signals of every table raised before a moment; the number deleted.
     */
    public function purge(DateTimeImmutable $before): int;
}

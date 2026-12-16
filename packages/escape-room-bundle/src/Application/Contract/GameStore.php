<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application\Contract;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * Where the games are kept, as the plain values `Game::toArray()` writes, with the moment the countdown of a running
 * game reaches zero, and a revision that each write of the game moves on.
 *
 * Two moves read a game at the same revision when they overlap; only the first to write it back lands, so that the
 * second cannot write over it a state it read before — a consent withdrawn, a team erased, a game forgotten.
 */
interface GameStore
{
    /**
     * Writes a new game at revision 0, and says whether it did: false when the identifier is taken.
     *
     * @param array<array-key, mixed> $values   the plain values `Game::toArray()` writes: the room, the team, the session…
     * @param ?DateTimeImmutable      $deadline when the countdown reaches zero; null while the game is paused or over
     */
    public function create(string $id, array $values, ?DateTimeImmutable $deadline): bool;

    /**
     * Writes the new state of a game read at a revision, and moves its revision on; false, and nothing written, when
     * the game was written since, or is no longer kept.
     *
     * @param array<array-key, mixed> $values   the plain values `Game::toArray()` writes
     * @param ?DateTimeImmutable      $deadline when the countdown reaches zero; null while the game is paused or over
     */
    public function update(string $id, int $revision, array $values, ?DateTimeImmutable $deadline): bool;

    /**
     * Takes the deadline away from a game whose countdown still runs, and says whether it did: of two runs that end
     * the same game at once, only the one whose claim lands ends it and tells its screens. The revision stays as it
     * is, so that the run that claimed writes the end.
     */
    public function claimExpiry(string $id): bool;

    /**
     * The game as written last, or null when there is no such game.
     */
    public function find(string $id): ?GameRecord;

    /**
     * The games whose countdown reached zero at a moment, the earliest first.
     *
     * @param int $limit how many, 1 or more
     *
     * @return list<string>
     */
    public function due(DateTimeImmutable $at, int $limit): array;

    /**
     * @return array<string, array<array-key, mixed>> the games of a team, by identifier
     */
    public function ofTeam(ResourceReference $team): array;

    /**
     * Writes the pseudonym in place of the team in each of its games, withdraws the consent to show their results,
     * and moves their revision on.
     *
     * @return int the games changed
     */
    public function eraseTeam(ResourceReference $team, ResourceReference $pseudonym): int;

    /**
     * Deletes the games; an identifier with no game is passed over.
     *
     * @return int the games deleted
     */
    public function forget(string ...$ids): int;
}

<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application\Contract;

use Phil\Resource\ResourceReference;
use Tilttek\EscapeRoom\RoomResult;

/**
 * Where the results of the teams that escaped are kept, by game, for the public leaderboard.
 *
 * A result is a copy of its game at one revision, the consent of the team included: it is written only while the
 * store of the games still holds the game at that revision, so that a move that lost the race, or a game erased in
 * between, never writes over what the last move wrote, nor brings a result back.
 */
interface ResultStore
{
    /**
     * Writes the result of a game as of a revision; nothing when the game is no longer at that revision, or no longer
     * kept.
     */
    public function record(string $game, int $revision, RoomResult $result): void;

    /**
     * The results the teams agreed to show, by final time, then by fewer hints, then by who escaped first.
     *
     * @param int $limit how many, 1 to 1 000
     *
     * @return list<RoomResult>
     */
    public function shown(string $room, int $limit): array;

    /**
     * @return array<string, RoomResult> the results of a team, by game
     */
    public function ofTeam(ResourceReference $team): array;

    /**
     * Deletes the results of a team, and so withdraws them from the leaderboard.
     *
     * @return int the results deleted
     */
    public function forgetTeam(ResourceReference $team): int;
}

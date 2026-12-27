<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Exception\PlayNotFound;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

/**
 * The plays as a member reads them: each through `Play::seenBy()`, so that a seat its holder has not confirmed is
 * anonymous to everybody but them and the member who logged the play.
 */
final readonly class PlayReader
{
    /** How many of the plays a member logged last are looked at for the games they play. */
    private const int RECENT = 50;

    public function __construct(
        private PlayLog $log,
        private PlayCatalog $catalog,
        private PlayerAccess $access,
    ) {
    }

    /**
     * The play, for the member who logged it, who holds or declined a seat of it, or who plays in its group.
     *
     * @throws PlayNotFound when there is none, or the member may not read it: nothing tells the two apart
     * @throws InvalidPlay  when the identifier is not one
     */
    public function play(string $id, string $member): Play
    {
        $play = $this->log->play($id);

        if ($member !== $play->recordedBy && !$play->seat($member) instanceof Seat && !$play->declinedBy($member) && !$this->readsGroup($play->group, $member)) {
            throw PlayNotFound::withId($id);
        }

        return $play->seenBy($member);
    }

    /**
     * The play, for the member who logged it only.
     *
     * @throws PlayNotFound when there is none, or somebody else logged it
     * @throws InvalidPlay  when the identifier is not one
     */
    public function logged(string $id, string $member): Play
    {
        $play = $this->log->play($id);

        return $member === $play->recordedBy ? $play : throw PlayNotFound::withId($id);
    }

    public function readsGroup(?string $group, string $member): bool
    {
        return null !== $group && isset($this->access->groups($member)[$group]);
    }

    /**
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Play>
     */
    public function page(PlayQuery $query, string $member, int $offset, int $limit): array
    {
        return array_map(static fn (Play $play): Play => $play->seenBy($member), $this->catalog->page($query, $offset, $limit));
    }

    public function count(PlayQuery $query): int
    {
        return $this->catalog->count($query);
    }

    /**
     * The games of the plays the member logged, the latest first.
     *
     * @return list<string>
     */
    public function recentGames(string $member, int $limit): array
    {
        $games = array_map(static fn (Play $play): string => $play->game, $this->catalog->page(PlayQuery::recordedBy($member), 0, self::RECENT));

        return \array_slice(array_unique($games), 0, $limit);
    }
}

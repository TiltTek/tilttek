<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

/**
 * Who posts: a table with open seats looking for players, or players looking for a table.
 */
enum PostKind: string
{
    /** A game master or a group with open seats, looking for players. */
    case Table = 'table';

    /** A player, or a group of players, looking for a table. */
    case Players = 'players';

    /**
     * The kind a post of this kind answers: a table looks for players, players look for a table.
     */
    public function counterpart(): self
    {
        return self::Table === $this ? self::Players : self::Table;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

/**
 * Who knows: a character, in the fiction, or a player, at the table.
 */
enum KnowerKind: string
{
    /** What the character learned in play, and may act on. */
    case Character = 'character';

    /** What the player knows out of character — a scene watched, a rule read —, which their character may not. */
    case Player = 'player';
}

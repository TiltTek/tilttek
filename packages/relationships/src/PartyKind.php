<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

/**
 * Who stands at one end of a link: a character of a player, or a character of the game master.
 */
enum PartyKind: string
{
    case Character = 'character';
    case NonPlayerCharacter = 'npc';
}

<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

/**
 * Who reads: the group of game masters, or the players, who never read the notes the game masters keep for themselves
 * nor the regions nobody has found yet.
 */
enum Perspective: string
{
    case GameMaster = 'game-master';
    case Players = 'players';
}

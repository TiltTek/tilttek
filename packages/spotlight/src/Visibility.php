<?php

declare(strict_types=1);

namespace Tilttek\Spotlight;

/**
 * Who sees each player's count: the game master alone, by default, or the whole table. The holder of the scene and the
 * queue of raised hands are seen by everyone either way.
 */
enum Visibility: string
{
    case GameMaster = 'game-master';
    case Table = 'table';
}

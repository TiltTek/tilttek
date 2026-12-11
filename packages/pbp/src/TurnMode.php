<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

/**
 * How the players of a scene take their turns: whenever they like, or one after the other in the order they were invited.
 * The game master posts at any time in either mode.
 */
enum TurnMode: string
{
    case Free = 'free';
    case Ordered = 'ordered';
}

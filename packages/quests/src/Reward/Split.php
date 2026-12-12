<?php

declare(strict_types=1);

namespace Tilttek\Quests\Reward;

/**
 * How a shared reward breaks a tie between equal remainders, as the club announces it: the member who contributed
 * first, or the members in the order of their references.
 */
enum Split: string
{
    case Earliest = 'earliest';
    case Reference = 'reference';
}

<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * The pace the group chooses; what each one does is set by the rules.
 */
enum Pace: string
{
    case Slow = 'slow';
    case Normal = 'normal';
    case Fast = 'fast';
}

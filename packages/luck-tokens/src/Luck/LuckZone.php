<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Luck;

/**
 * Where a roll falls between its lowest and its highest result, as an `EvolvingLuck` rule cuts that range.
 */
enum LuckZone: string
{
    case Low = 'low';
    case Middle = 'middle';
    case High = 'high';
}

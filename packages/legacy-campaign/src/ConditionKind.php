<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

/**
 * The shapes a condition takes.
 */
enum ConditionKind: string
{
    case Unlocked = 'unlocked';
    case Destroyed = 'destroyed';
    case Marked = 'marked';
    case Week = 'week';
    case AllOf = 'all-of';
    case AnyOf = 'any-of';
    case Manual = 'manual';
}

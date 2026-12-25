<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

/**
 * What a permanent change did.
 */
enum ChangeKind: string
{
    case Unlocked = 'unlocked';
    case Destroyed = 'destroyed';
    case Marked = 'marked';
    case EnvelopeOpened = 'envelope-opened';
    case WeekStarted = 'week-started';
}

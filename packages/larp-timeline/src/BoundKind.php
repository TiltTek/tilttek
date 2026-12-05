<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

/**
 * What is known of a bound of an entry: its date, nothing — it happened, but when is not known —, or that there is
 * none yet — a truce still in force has an open end.
 */
enum BoundKind: string
{
    case Known = 'known';
    case Unknown = 'unknown';
    case Open = 'open';
}

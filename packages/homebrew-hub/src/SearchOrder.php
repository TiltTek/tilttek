<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

/**
 * How a search orders the homebrews it finds.
 */
enum SearchOrder: string
{
    /** The most endorsed first, then the latest release the most recent, then by identifier. */
    case MostEndorsed = 'most-endorsed';

    /** The latest release the most recent first, then by identifier. */
    case RecentlyReleased = 'recently-released';
}

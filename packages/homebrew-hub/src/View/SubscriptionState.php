<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\View;

/**
 * Where a table stands with a homebrew it follows.
 */
enum SubscriptionState: string
{
    /** The table holds the latest release. */
    case UpToDate = 'up-to-date';

    /** A release later than the one the table adopted was published. */
    case UpdateAvailable = 'update-available';

    /** The author retired the homebrew, or it is no longer found: the table keeps the release it adopted. */
    case Retired = 'retired';
}

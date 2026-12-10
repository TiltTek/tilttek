<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * Whether a planned session took place.
 */
enum SessionOutcome: string
{
    case Held = 'held';
    case Cancelled = 'cancelled';
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

/**
 * Where a pledge stands: offered by the player, accepted for the need, received by the staff, or set aside — withdrawn
 * by the player, declined by the staff.
 */
enum PledgeState: string
{
    case Offered = 'offered';
    case Accepted = 'accepted';
    case Received = 'received';
    case Withdrawn = 'withdrawn';
    case Declined = 'declined';
}

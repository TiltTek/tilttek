<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

use Tilttek\TablePresence\Availability;

/**
 * A member said something else of themselves: here, away, or on a break.
 */
final readonly class AvailabilityChanged implements MemberEvent
{
    public function __construct(public string $table, public string $member, public Availability $availability)
    {
    }
}

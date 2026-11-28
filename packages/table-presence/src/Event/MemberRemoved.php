<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A member was removed from the table, with their presence.
 */
final readonly class MemberRemoved implements MemberEvent
{
    public function __construct(public string $table, public string $member)
    {
    }
}

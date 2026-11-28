<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A member's presence was erased: their connections, their contact and what they said of themselves.
 */
final readonly class PresenceForgotten implements MemberEvent
{
    public function __construct(public string $table, public string $member)
    {
    }
}

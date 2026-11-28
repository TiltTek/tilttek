<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A member left the table: no live connection, and the grace delay is over.
 */
final readonly class MemberLeft implements MemberEvent
{
    public function __construct(public string $table, public string $member)
    {
    }
}

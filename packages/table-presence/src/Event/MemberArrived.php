<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A member is at the table: their first connection, once per stay however many tabs they open.
 */
final readonly class MemberArrived implements MemberEvent
{
    public function __construct(public string $table, public string $member)
    {
    }
}

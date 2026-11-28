<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A member was admitted to the table.
 */
final readonly class MemberAdmitted implements MemberEvent
{
    public function __construct(public string $table, public string $member)
    {
    }
}

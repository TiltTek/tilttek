<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

use Tilttek\TablePresence\Visibility;

/**
 * A member changed who sees their presence.
 */
final readonly class VisibilityChanged implements MemberEvent
{
    public function __construct(public string $table, public string $member, public Visibility $visibility)
    {
    }
}

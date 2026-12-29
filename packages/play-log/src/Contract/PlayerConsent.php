<?php

declare(strict_types=1);

namespace Tilttek\PlayLog\Contract;

/**
 * Whether a member agreed beforehand that the plays another member records in a group are linked to them without
 * asking: a friend, a group they joined, a setting of their account. The group reads the member's name, so an agreement
 * to one is never an agreement to another. Without it, every seat of another member waits for their confirmation.
 */
interface PlayerConsent
{
    /**
     * @param string|null $group the group the play has once kept, or null when it has none
     */
    public function allows(string $member, string $recordedBy, ?string $group): bool;
}

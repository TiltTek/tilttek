<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Contract;

/**
 * Whether a member blocked a viewer: a blocked viewer sees the member as offline, whatever the member's visibility.
 */
interface BlockList
{
    public function blocks(string $member, string $viewer): bool;
}

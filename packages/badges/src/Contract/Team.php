<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use Phil\Resource\ResourceReference;

/**
 * Who belongs to the team that tries the draft badges before they are published: the application decides, from its
 * roles or a list.
 */
interface Team
{
    public function includes(ResourceReference $member): bool;
}

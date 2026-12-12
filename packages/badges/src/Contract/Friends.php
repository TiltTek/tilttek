<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use Phil\Resource\ResourceReference;

/**
 * The circle of friends, as the site keeps it, for comparing badges between friends.
 */
interface Friends
{
    public function areFriends(ResourceReference $member, ResourceReference $other): bool;
}

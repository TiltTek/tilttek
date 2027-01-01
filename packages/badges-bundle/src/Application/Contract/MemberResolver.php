<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Application\Contract;

use Phil\Resource\ResourceReference;

/**
 * Who scans the code of a badge: the application's reference of the signed-in member, `member:44`, or null for a
 * visitor. The reference is the one the application's other calls to `Badges` use.
 */
interface MemberResolver
{
    public function current(): ?ResourceReference;
}

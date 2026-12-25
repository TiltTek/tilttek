<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\MemberDirectory;

/**
 * No member is named.
 */
final readonly class NoMemberDirectory implements MemberDirectory
{
    #[Override]
    public function names(array $members): array
    {
        return [];
    }
}

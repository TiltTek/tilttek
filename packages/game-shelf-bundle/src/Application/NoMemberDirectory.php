<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Override;
use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;

/**
 * No member is named.
 */
final readonly class NoMemberDirectory implements MemberDirectory
{
    #[Override]
    public function names(?string $viewer, array $members): array
    {
        return [];
    }
}

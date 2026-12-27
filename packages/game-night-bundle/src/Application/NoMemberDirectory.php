<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;

/**
 * No member is named: who plans a night hosts it.
 */
final readonly class NoMemberDirectory implements MemberDirectory
{
    #[Override]
    public function names(array $members, string $viewer): array
    {
        return [];
    }

    #[Override]
    public function hosts(): array
    {
        return [];
    }
}

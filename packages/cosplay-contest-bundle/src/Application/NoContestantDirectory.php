<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Override;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;

/**
 * No member is named nor offered: every entry is a solo one, and there is no judge.
 */
final readonly class NoContestantDirectory implements ContestantDirectory
{
    #[Override]
    public function names(array $members): array
    {
        return [];
    }

    #[Override]
    public function companions(string $member): array
    {
        return [];
    }

    #[Override]
    public function judges(string $contest): array
    {
        return [];
    }
}

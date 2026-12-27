<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Override;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;

/**
 * Visitors only, until the application says who its members are.
 */
final readonly class NoContestAccess implements ContestAccess
{
    #[Override]
    public function member(): ?string
    {
        return null;
    }

    #[Override]
    public function organizes(string $member, string $contest): bool
    {
        return false;
    }

    #[Override]
    public function creates(string $member): bool
    {
        return false;
    }
}

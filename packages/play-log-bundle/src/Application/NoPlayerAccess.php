<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Override;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

/**
 * Nobody opens anything, until the application says who its members are.
 */
final readonly class NoPlayerAccess implements PlayerAccess
{
    #[Override]
    public function member(): ?string
    {
        return null;
    }

    #[Override]
    public function groups(string $member): array
    {
        return [];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;

/**
 * Nobody opens anything, until the application says who its members are.
 */
final readonly class NoNightAccess implements NightAccess
{
    #[Override]
    public function member(): ?string
    {
        return null;
    }

    #[Override]
    public function plans(string $member): bool
    {
        return false;
    }

    #[Override]
    public function manages(string $member): bool
    {
        return false;
    }
}

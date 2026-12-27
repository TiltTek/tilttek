<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Override;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;

/**
 * Nobody opens anything, until the application says who its members are.
 */
final readonly class NoShelfAccess implements ShelfAccess
{
    #[Override]
    public function member(): ?string
    {
        return null;
    }

    #[Override]
    public function opens(?string $viewer, string $owner): bool
    {
        return false;
    }
}

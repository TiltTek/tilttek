<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;

/**
 * Nobody opens anything, until the application says who its members are.
 */
final readonly class NoSessionAccess implements SessionAccess
{
    #[Override]
    public function member(): ?string
    {
        return null;
    }
}

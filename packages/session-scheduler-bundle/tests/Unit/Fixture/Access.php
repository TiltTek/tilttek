<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;

/**
 * The member the test says who looks; nobody at first.
 */
final class Access implements SessionAccess
{
    public ?string $member = null;

    #[Override]
    public function member(): ?string
    {
        return $this->member;
    }
}

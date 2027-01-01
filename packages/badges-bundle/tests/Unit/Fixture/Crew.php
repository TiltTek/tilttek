<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Team;

/**
 * A team of one member.
 */
final readonly class Crew implements Team
{
    public function __construct(
        private string $member,
    ) {
    }

    #[Override]
    public function includes(ResourceReference $member): bool
    {
        return $this->member === $member->toString();
    }
}

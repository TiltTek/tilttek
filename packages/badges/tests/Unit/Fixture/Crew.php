<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Team;

/**
 * A team of the members it lists, by reference.
 */
final readonly class Crew implements Team
{
    /**
     * @param list<string> $members
     */
    public function __construct(
        private array $members,
    ) {
    }

    #[Override]
    public function includes(ResourceReference $member): bool
    {
        return \in_array($member->toString(), $this->members, true);
    }
}

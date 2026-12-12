<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Friends;

/**
 * Friends by the pairs the test lists, either way round.
 */
final readonly class Circle implements Friends
{
    /**
     * @param list<array{string, string}> $pairs
     */
    public function __construct(
        private array $pairs,
    ) {
    }

    #[Override]
    public function areFriends(ResourceReference $member, ResourceReference $other): bool
    {
        return \in_array([$member->toString(), $other->toString()], $this->pairs, true) || \in_array([$other->toString(), $member->toString()], $this->pairs, true);
    }
}

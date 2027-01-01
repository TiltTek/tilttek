<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use RuntimeException;
use Tilttek\Badges\Award;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\Badges\Store\InMemoryAwardStore;

/**
 * Awards in memory, whose erasure fails while the store is stuck.
 */
final class StuckAwardStore implements AwardStore
{
    public bool $stuck = false;

    public function __construct(
        private readonly InMemoryAwardStore $store,
    ) {
    }

    #[Override]
    public function add(Award $award): bool
    {
        return $this->store->add($award);
    }

    #[Override]
    public function markDelivered(Award $award): void
    {
        $this->store->markDelivered($award);
    }

    #[Override]
    public function undelivered(ResourceReference $member): array
    {
        return $this->store->undelivered($member);
    }

    #[Override]
    public function withdraw(Award $award): bool
    {
        return $this->store->withdraw($award);
    }

    #[Override]
    public function withdrawn(ResourceReference $member): array
    {
        return $this->store->withdrawn($member);
    }

    #[Override]
    public function remove(Award $award): void
    {
        $this->store->remove($award);
    }

    #[Override]
    public function of(ResourceReference $member, ?string $badge = null): array
    {
        return $this->store->of($member, $badge);
    }

    #[Override]
    public function forgetDerived(?DateTimeImmutable $since): array
    {
        return $this->store->forgetDerived($since);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->stuck ? throw new RuntimeException('The store is stuck.') : $this->store->eraseMember($member);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Source;
use Tilttek\Collections\Store\CopyStore;
use Tilttek\Collections\Store\InMemoryCopyStore;

/**
 * Copies in memory that another process moves between the check and the move: every reassignment and every consumption fails.
 */
final readonly class RacingCopyStore implements CopyStore
{
    public function __construct(
        private InMemoryCopyStore $inner = new InMemoryCopyStore(),
    ) {
    }

    #[Override]
    public function add(Copy $copy, CollectionKey $key): bool
    {
        return $this->inner->add($copy, $key);
    }

    #[Override]
    public function given(CollectionKey $key): ?Copy
    {
        return $this->inner->given($key);
    }

    #[Override]
    public function claimsOf(ResourceReference $member): array
    {
        return $this->inner->claimsOf($member);
    }

    #[Override]
    public function find(string $id): ?Copy
    {
        return $this->inner->find($id);
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->inner->ofMember($member);
    }

    #[Override]
    public function reassign(string $id, ResourceReference $from, ResourceReference $to): bool
    {
        return false;
    }

    #[Override]
    public function takeBack(CollectionKey $key, ResourceReference $member): bool
    {
        return $this->inner->takeBack($key, $member);
    }

    #[Override]
    public function consume(string $id, ResourceReference $member): bool
    {
        return false;
    }

    #[Override]
    public function forget(Source $source, ?DateTimeImmutable $since): int
    {
        return $this->inner->forget($source, $since);
    }

    #[Override]
    public function eraseOwner(ResourceReference $member): int
    {
        return $this->inner->eraseOwner($member);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Award;
use Tilttek\Badges\Claim;
use Tilttek\Badges\Contract\ClaimStore;

/**
 * A claim store where another reviewer always decides first.
 */
final readonly class RacingClaimStore implements ClaimStore
{
    public function __construct(
        private ClaimStore $store,
    ) {
    }

    #[Override]
    public function add(Claim $claim): void
    {
        $this->store->add($claim);
    }

    #[Override]
    public function get(string $id): ?Claim
    {
        return $this->store->get($id);
    }

    #[Override]
    public function decide(Claim $claim): bool
    {
        return false;
    }

    #[Override]
    public function decideWith(Claim $claim, callable $award): ?Award
    {
        return null;
    }

    #[Override]
    public function pending(?string $badge, int $limit, ?string $after = null): array
    {
        return $this->store->pending($badge, $limit, $after);
    }

    #[Override]
    public function about(ResourceReference $candidate, string $badge): array
    {
        return $this->store->about($candidate, $badge);
    }

    #[Override]
    public function openBy(ResourceReference $nominator): int
    {
        return $this->store->openBy($nominator);
    }

    #[Override]
    public function openFor(string $badge): int
    {
        return $this->store->openFor($badge);
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->store->ofMember($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->store->eraseMember($member);
    }
}

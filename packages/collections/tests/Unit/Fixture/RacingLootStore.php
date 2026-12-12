<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootStore;

/**
 * A loot store where another process always wrote the drop first: nothing is found before the drop is added, the
 * addition loses, and the winner is found after.
 */
final class RacingLootStore implements LootStore
{
    private bool $lost = false;

    public function __construct(
        private readonly LootDrop $winner,
    ) {
    }

    #[Override]
    public function add(LootDrop $drop): bool
    {
        $this->lost = true;

        return false;
    }

    #[Override]
    public function find(string $activity): ?LootDrop
    {
        return $this->lost ? $this->winner : null;
    }

    #[Override]
    public function countOn(ResourceReference $member, string $day): int
    {
        return 0;
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return [];
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        return 0;
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return 0;
    }
}

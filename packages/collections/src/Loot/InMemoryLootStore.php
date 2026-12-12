<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;

/**
 * The drops in memory.
 */
final class InMemoryLootStore implements LootStore
{
    /**
     * @var array<string, LootDrop> by activity
     */
    private array $drops = [];

    #[Override]
    public function add(LootDrop $drop): bool
    {
        if (isset($this->drops[$drop->activity])) {
            return false;
        }

        $this->drops[$drop->activity] = $drop;

        return true;
    }

    #[Override]
    public function find(string $activity): ?LootDrop
    {
        return $this->drops[$activity] ?? null;
    }

    #[Override]
    public function countOn(ResourceReference $member, string $day): int
    {
        return \count(array_filter($this->drops, static fn (LootDrop $drop): bool => $drop->day === $day && $drop->member->equals($member)));
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        $drops = array_filter($this->drops, static fn (LootDrop $drop): bool => $drop->member->equals($member));
        usort($drops, static fn (LootDrop $a, LootDrop $b): int => [$a->droppedAt->getTimestamp(), $a->activity] <=> [$b->droppedAt->getTimestamp(), $b->activity]);

        return $drops;
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        $forgotten = array_filter($this->drops, static fn (LootDrop $drop): bool => !$since instanceof DateTimeImmutable || $drop->droppedAt->getTimestamp() >= $since->getTimestamp());
        $this->drops = array_diff_key($this->drops, $forgotten);

        return \count($forgotten);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        $erased = array_filter($this->drops, static fn (LootDrop $drop): bool => $drop->member->equals($member));
        $this->drops = array_diff_key($this->drops, $erased);

        return \count($erased);
    }

    /**
     * Empties the store: a long-running process, such as a worker that serves one request after another, calls it
     * between two of them, so that each starts as a new process would.
     */
    public function reset(): void
    {
        $this->drops = [];
    }
}

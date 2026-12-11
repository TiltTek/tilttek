<?php

declare(strict_types=1);

namespace Tilttek\Badges\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Holders;

/**
 * The holders counted in memory, from the awards of an `InMemoryAwardStore` and the last activity noted of each member:
 * for tests, scripts and examples.
 */
final class InMemoryHolders implements Holders
{
    /**
     * The moment of each member's last activity, by reference.
     *
     * @var array<string, DateTimeImmutable>
     */
    private array $lastActive = [];

    public function __construct(
        private readonly InMemoryAwardStore $awards,
    ) {
    }

    /**
     * Notes an activity of the member at that moment; an earlier one than the last noted changes nothing.
     */
    public function seen(ResourceReference $member, DateTimeImmutable $at): void
    {
        $key = $member->toString();
        $this->lastActive[$key] = max($this->lastActive[$key] ?? $at, $at);
    }

    #[Override]
    public function active(DateTimeImmutable $since): int
    {
        return \count(array_filter($this->lastActive, static fn (DateTimeImmutable $at): bool => $at >= $since));
    }

    #[Override]
    public function holding(string $badge, ?DateTimeImmutable $activeSince = null): int
    {
        $holders = $this->awards->holders($badge);

        if (!$activeSince instanceof DateTimeImmutable) {
            return \count($holders);
        }

        return \count(array_filter($holders, fn (ResourceReference $member): bool => isset($this->lastActive[$member->toString()]) && $this->lastActive[$member->toString()] >= $activeSince));
    }
}

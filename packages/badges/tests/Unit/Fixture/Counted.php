<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Tilttek\Badges\Contract\Holders;

/**
 * Holders counted in the order the test says, the last count from then on: a place may go between two of them.
 */
final class Counted implements Holders
{
    /**
     * @param non-empty-list<int> $counts
     */
    public function __construct(
        public array $counts,
    ) {
    }

    #[Override]
    public function active(DateTimeImmutable $since): int
    {
        return 0;
    }

    #[Override]
    public function holding(string $badge, ?DateTimeImmutable $activeSince = null): int
    {
        return \count($this->counts) > 1 ? array_shift($this->counts) : $this->counts[0];
    }
}

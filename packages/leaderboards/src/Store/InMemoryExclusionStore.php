<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards\Store;

use DateTimeInterface;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\Exclusion;

/**
 * The exclusions in memory, forgotten with the process: for tests, scripts and examples.
 */
final class InMemoryExclusionStore implements ExclusionStore
{
    /**
     * @var array<string, Exclusion>
     */
    private array $exclusions = [];

    #[Override]
    public function save(Exclusion $exclusion): void
    {
        $this->exclusions[json_encode([$exclusion->member->toString(), $exclusion->board, $exclusion->from->format(DateTimeInterface::RFC3339_EXTENDED)], \JSON_THROW_ON_ERROR)] = $exclusion;
    }

    #[Override]
    public function of(ResourceReference $member): array
    {
        $exclusions = array_filter($this->exclusions, static fn (Exclusion $exclusion): bool => $exclusion->member->equals($member));
        usort($exclusions, static fn (Exclusion $a, Exclusion $b): int => [$a->from, $a->board ?? ''] <=> [$b->from, $b->board ?? '']);

        return $exclusions;
    }

    #[Override]
    public function concerning(string $board): array
    {
        return array_values(array_filter($this->exclusions, static fn (Exclusion $exclusion): bool => $exclusion->appliesTo($board)));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        $count = \count($this->exclusions);
        $this->exclusions = array_filter($this->exclusions, static fn (Exclusion $exclusion): bool => !$exclusion->member->equals($member));

        return $count - \count($this->exclusions);
    }

    /**
     * Empties the store: a long-running process, such as a worker that serves one request after another, calls it
     * between two of them, so that each starts as a new process would.
     */
    public function reset(): void
    {
        $this->exclusions = [];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\Memory;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * The log of the towers in memory, for tests; it is emptied between two requests of a long-running process.
 */
final class InMemoryTowerDropRepository implements TowerDropRepository
{
    /**
     * @var array<int, TowerDrop>
     */
    private array $drops = [];

    /**
     * @var array<string, TowerCursor>
     */
    private array $cursors = [];

    #[Override]
    public function append(ResourceReference $table, string $roll, ?ResourceReference $roller, DateTimeImmutable $at): TowerDrop
    {
        $cursor = $this->cursor($table)->advanced();
        $this->cursors[$table->toString()] = $cursor;
        $drop = TowerDrop::drop($table, $cursor->lastPosition(), $roll, $roller, $at);
        $this->drops[] = $drop;

        return $drop;
    }

    #[Override]
    public function after(ResourceReference $table, int $position, int $limit): array
    {
        $drops = array_filter($this->of($table), static fn (TowerDrop $drop): bool => $drop->position() > $position);

        return \array_slice($drops, 0, $limit);
    }

    #[Override]
    public function latest(ResourceReference $table, int $limit): array
    {
        return \array_slice($this->of($table), -$limit);
    }

    #[Override]
    public function at(ResourceReference $table, int $position): ?TowerDrop
    {
        foreach ($this->of($table) as $drop) {
            if ($drop->position() === $position) {
                return $drop;
            }
        }

        return null;
    }

    #[Override]
    public function eraseRoller(ResourceReference $roller): int
    {
        $kept = array_filter($this->drops, static fn (TowerDrop $drop): bool => true !== $drop->roller()?->equals($roller));
        $erased = \count($this->drops) - \count($kept);
        $this->drops = $kept;

        return $erased;
    }

    #[Override]
    public function generation(ResourceReference $table): int
    {
        return $this->cursor($table)->generation();
    }

    #[Override]
    public function renew(ResourceReference $table): int
    {
        $cursor = $this->cursor($table)->renewed();
        $this->cursors[$table->toString()] = $cursor;

        return $cursor->generation();
    }

    /**
     * Empties the log, so that each request of a long-running process starts as a new process would.
     */
    public function reset(): void
    {
        $this->drops = [];
        $this->cursors = [];
    }

    private function cursor(ResourceReference $table): TowerCursor
    {
        return $this->cursors[$table->toString()] ?? TowerCursor::of($table);
    }

    /**
     * @return array<int, TowerDrop>
     */
    private function of(ResourceReference $table): array
    {
        return array_filter($this->drops, static fn (TowerDrop $drop): bool => $drop->table()->equals($table));
    }
}

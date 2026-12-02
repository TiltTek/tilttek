<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Memory;

use Override;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository;

/**
 * The goals in memory, for tests, emptied between two requests of a worker by `reset()`.
 */
final class InMemoryGoalRepository implements GoalRepository
{
    /** @var array<string, array<int, ReadingGoal>> by reader, then year */
    private array $goals = [];

    #[Override]
    public function goal(string $member, int $year): ?ReadingGoal
    {
        return $this->goals[$member][$year] ?? null;
    }

    #[Override]
    public function save(string $member, ReadingGoal $goal): void
    {
        $this->goals[$member][$goal->year] = $goal;
    }

    #[Override]
    public function remove(string $member, int $year): void
    {
        unset($this->goals[$member][$year]);
    }

    public function reset(): void
    {
        $this->goals = [];
    }
}

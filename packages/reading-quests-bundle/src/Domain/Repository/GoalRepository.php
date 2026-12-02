<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Domain\Repository;

use Tilttek\ReadingQuests\ReadingGoal;

/**
 * Where each reader's goals are kept, one per calendar year. The reader is a resource reference such as `member:44`.
 */
interface GoalRepository
{
    public function goal(string $member, int $year): ?ReadingGoal;

    /**
     * Keeps the goal of its year, in place of the one the reader had.
     */
    public function save(string $member, ReadingGoal $goal): void;

    public function remove(string $member, int $year): void;
}

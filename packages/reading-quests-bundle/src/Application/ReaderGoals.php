<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Application;

use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\GoalProgress;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingGoals;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository;

/**
 * Each reader's yearly goals: set, changed during the year without loss, removed, and read against the activity
 * journal. An amount is counted in the unit the site measures reading in. It keeps no state between calls.
 */
final readonly class ReaderGoals
{
    public function __construct(
        private GoalRepository $goals,
        private ReadingGoals $progress,
        private ReadingUnit $unit,
    ) {
    }

    /**
     * Sets the reader's goal for `$year` to `$books` books finished, in place of the one they had.
     *
     * @throws InvalidReadingQuest when the reader is not a resource reference, or the year or the target is out of
     *                             bounds
     */
    public function setBooks(string $member, int $year, int $books): ReadingGoal
    {
        return $this->keep($member, ReadingGoal::books($year, $books));
    }

    /**
     * Sets the reader's goal for `$year` to `$amount` pages or minutes read, the unit the site measures in.
     *
     * @throws InvalidReadingQuest when the reader is not a resource reference, or the year or the target is out of
     *                             bounds
     */
    public function setAmount(string $member, int $year, int $amount): ReadingGoal
    {
        return $this->keep($member, ReadingGoal::amount($year, $amount, $this->unit));
    }

    /**
     * @throws InvalidReadingQuest when the reader is not a resource reference
     */
    public function goal(string $member, int $year): ?ReadingGoal
    {
        return $this->goals->goal(Readers::reference($member), $year);
    }

    /**
     * @throws InvalidReadingQuest when the reader is not a resource reference
     */
    public function remove(string $member, int $year): void
    {
        $this->goals->remove(Readers::reference($member), $year);
    }

    /**
     * Where the reader stands on their goal for `$year`; null when they set none.
     *
     * @throws InvalidReadingQuest when the reader is not a resource reference
     */
    public function progress(string $member, int $year): ?GoalProgress
    {
        $member = Readers::reference($member);
        $goal = $this->goals->goal($member, $year);

        return $goal instanceof ReadingGoal ? $this->progress->progress($member, $goal) : null;
    }

    private function keep(string $member, ReadingGoal $goal): ReadingGoal
    {
        $this->goals->save(Readers::reference($member), $goal);

        return $goal;
    }
}

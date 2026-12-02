<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * What every repository of goals does: one goal per reader and year, replaced, removed.
 */
abstract class GoalRepositoryContract extends TestCase
{
    abstract protected function repository(): GoalRepository;

    public function testAReaderWithoutAGoalHasNone(): void
    {
        self::assertNull($this->repository()->goal(Shelf::READER, 2026));
    }

    public function testAGoalIsKeptAsItWasGiven(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));
        $repository->save(Shelf::READER, ReadingGoal::amount(2027, 3000, ReadingUnit::Pages));
        $repository->save(Shelf::READER, ReadingGoal::amount(2028, 600, ReadingUnit::Minutes));

        self::assertEquals(ReadingGoal::books(2026, 12), $repository->goal(Shelf::READER, 2026));
        self::assertEquals(ReadingGoal::amount(2027, 3000, ReadingUnit::Pages), $repository->goal(Shelf::READER, 2027));
        self::assertEquals(ReadingGoal::amount(2028, 600, ReadingUnit::Minutes), $repository->goal(Shelf::READER, 2028));
    }

    public function testAGoalReplacesTheOneOfItsYear(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));
        $repository->save(Shelf::READER, ReadingGoal::amount(2026, 3000, ReadingUnit::Pages));
        $repository->save(Shelf::READER, ReadingGoal::amount(2026, 3000, ReadingUnit::Pages));

        self::assertEquals(ReadingGoal::amount(2026, 3000, ReadingUnit::Pages), $repository->goal(Shelf::READER, 2026));
    }

    public function testARemovedGoalIsGoneAndTheOthersStay(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));
        $repository->save(Shelf::READER, ReadingGoal::books(2027, 5));
        $repository->save('member:45', ReadingGoal::books(2026, 7));
        $repository->remove(Shelf::READER, 2026);
        $repository->remove(Shelf::READER, 2030);

        self::assertNull($repository->goal(Shelf::READER, 2026));
        self::assertSame(5, $repository->goal(Shelf::READER, 2027)?->target);
        self::assertSame(7, $repository->goal('member:45', 2026)?->target);
    }
}

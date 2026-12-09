<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Override;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * The goals on DBAL against the database of each subclass: SQLite in memory, MySQL and PostgreSQL on their servers.
 * MySQL counts the rows an `UPDATE` changed, not those it matched: a goal saved again unchanged meets the insertion.
 */
abstract class DbalGoalRepositoryTestCase extends GoalRepositoryContract
{
    protected Connection $connection;

    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testEveryGoalOfAReaderByYearThenErased(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, ReadingGoal::books(2027, 5));
        $repository->save(Shelf::READER, ReadingGoal::amount(2026, 600, ReadingUnit::Minutes));
        $repository->save('member:45', ReadingGoal::books(2026, 7));

        self::assertEquals([ReadingGoal::amount(2026, 600, ReadingUnit::Minutes), ReadingGoal::books(2027, 5)], $repository->goalsOf(Shelf::READER));
        $repository->eraseMember(Shelf::READER);
        self::assertSame([], $repository->goalsOf(Shelf::READER));
        self::assertSame(7, $repository->goal('member:45', 2026)?->target);
    }

    abstract protected function connection(): Connection;

    #[Override]
    protected function repository(): DbalGoalRepository
    {
        return new DbalGoalRepository($this->connection);
    }
}

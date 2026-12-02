<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Middleware;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(DbalGoalRepository::class)]
final class DbalGoalRepositoryTest extends GoalRepositoryContract
{
    public function testAnUpdateThatReportsNoRowStillReplacesTheGoal(): void
    {
        $middleware = new Middleware();
        $repository = new DbalGoalRepository(Database::connection($middleware));
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));

        $middleware->unmatched('UPDATE '.ReadingTables::GOALS);
        $repository->save(Shelf::READER, ReadingGoal::amount(2026, 3000, ReadingUnit::Pages));

        self::assertEquals(ReadingGoal::amount(2026, 3000, ReadingUnit::Pages), $repository->goal(Shelf::READER, 2026));
    }

    public function testAGoalThatIsUpdatedIsNeverInsertedAgain(): void
    {
        $middleware = new Middleware();
        $repository = new DbalGoalRepository(Database::connection($middleware));
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));

        $middleware->lock('INSERT INTO '.ReadingTables::GOALS);
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 15));

        self::assertSame(15, $repository->goal(Shelf::READER, 2026)?->target);
    }

    public function testEveryGoalOfAReaderByYearThenErased(): void
    {
        $repository = new DbalGoalRepository(Database::connection());
        $repository->save(Shelf::READER, ReadingGoal::books(2027, 5));
        $repository->save(Shelf::READER, ReadingGoal::amount(2026, 600, ReadingUnit::Minutes));
        $repository->save('member:45', ReadingGoal::books(2026, 7));

        self::assertEquals([ReadingGoal::amount(2026, 600, ReadingUnit::Minutes), ReadingGoal::books(2027, 5)], $repository->goalsOf(Shelf::READER));
        $repository->eraseMember(Shelf::READER);
        self::assertSame([], $repository->goalsOf(Shelf::READER));
        self::assertSame(7, $repository->goal('member:45', 2026)?->target);
    }

    #[Override]
    protected function repository(): DbalGoalRepository
    {
        return new DbalGoalRepository(Database::connection());
    }
}

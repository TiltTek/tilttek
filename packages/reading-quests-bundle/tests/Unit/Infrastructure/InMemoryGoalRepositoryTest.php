<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryGoalRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(InMemoryGoalRepository::class)]
final class InMemoryGoalRepositoryTest extends GoalRepositoryContract
{
    public function testResetEmptiesIt(): void
    {
        $repository = new InMemoryGoalRepository();
        $repository->save(Shelf::READER, ReadingGoal::books(2026, 12));
        $repository->reset();

        self::assertNull($repository->goal(Shelf::READER, 2026));
    }

    #[Override]
    protected function repository(): InMemoryGoalRepository
    {
        return new InMemoryGoalRepository();
    }
}

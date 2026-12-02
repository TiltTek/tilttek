<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingGoals;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingVerbs;
use Tilttek\ReadingQuestsBundle\Application\ReaderGoals;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryGoalRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReaderGoals::class)]
final class ReaderGoalsTest extends TestCase
{
    private Journal $journal;

    private InMemoryGoalRepository $repository;

    private ReaderGoals $goals;

    protected function setUp(): void
    {
        $clock = new MockClock('2026-07-02 12:00:00 UTC');
        $this->journal = new Journal(new InMemoryActivityLog(), $clock);
        $this->repository = new InMemoryGoalRepository();
        $this->goals = new ReaderGoals($this->repository, new ReadingGoals($this->journal, $clock, new DateTimeZone('UTC')), ReadingUnit::Minutes);
    }

    public function testAGoalOfBooksIsKeptAndRead(): void
    {
        $goal = $this->goals->setBooks(Shelf::READER, 2026, 4);
        $this->journal->record(Activity::of('f1', Shelf::READER, ReadingVerbs::FINISHED, new DateTimeImmutable('2026-07-01 10:00:00 UTC'), 'book:a'));

        self::assertEquals(ReadingGoal::books(2026, 4), $goal);
        self::assertEquals($goal, $this->goals->goal(Shelf::READER, 2026));
        self::assertEquals($goal, $this->repository->goal(Shelf::READER, 2026));
        $progress = $this->goals->progress(Shelf::READER, 2026);
        self::assertNotNull($progress);
        self::assertSame([1, 4], [$progress->done, $progress->target]);
    }

    public function testAnAmountIsCountedInTheUnitOfTheSite(): void
    {
        $goal = $this->goals->setAmount(Shelf::READER, 2026, 600);
        $this->journal->record(Activity::of('r1', Shelf::READER, ReadingVerbs::READ, new DateTimeImmutable('2026-07-01 10:00:00 UTC'), 'book:a', 90, ['unit' => 'minutes']));

        self::assertSame(ReadingUnit::Minutes, $goal->unit);
        self::assertSame(90, $this->goals->progress(Shelf::READER, 2026)?->done);
    }

    public function testChangingTheTargetReplacesTheGoalOfTheYear(): void
    {
        $this->goals->setBooks(Shelf::READER, 2026, 4);
        $this->goals->setBooks(Shelf::READER, 2026, 10);
        $this->goals->setBooks(Shelf::READER, 2027, 3);

        self::assertSame(10, $this->goals->goal(Shelf::READER, 2026)?->target);
        self::assertSame(3, $this->goals->goal(Shelf::READER, 2027)?->target);
    }

    public function testARemovedGoalHasNoProgress(): void
    {
        $this->goals->setBooks(Shelf::READER, 2026, 4);
        $this->goals->remove(Shelf::READER, 2026);

        self::assertNull($this->goals->goal(Shelf::READER, 2026));
        self::assertNull($this->goals->progress(Shelf::READER, 2026));
    }

    public function testEveryCallNeedsAResourceReference(): void
    {
        $calls = [
            fn (): mixed => $this->goals->setBooks('44', 2026, 1),
            fn (): mixed => $this->goals->setAmount('44', 2026, 1),
            fn (): mixed => $this->goals->goal('44', 2026),
            fn (): mixed => $this->goals->progress('44', 2026),
            function (): void {
                $this->goals->remove('44', 2026);
            },
        ];

        foreach ($calls as $call) {
            try {
                $call();
                self::fail('The reader is refused.');
            } catch (InvalidReadingQuest $invalidReadingQuest) {
                self::assertStringContainsString('"44"', $invalidReadingQuest->getMessage());
            }
        }
    }

    public function testATargetOutOfBoundsKeepsNothing(): void
    {
        try {
            $this->goals->setBooks(Shelf::READER, 2026, 0);
            self::fail('The target is refused.');
        } catch (InvalidReadingQuest) {
            self::assertNull($this->repository->goal(Shelf::READER, 2026));
        }
    }
}

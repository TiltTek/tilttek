<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\InvalidResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\GoalProgress;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingGoals;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingVerbs;

#[CoversClass(ReadingGoal::class)]
#[CoversClass(ReadingGoals::class)]
#[CoversClass(GoalProgress::class)]
final class ReadingGoalsTest extends TestCase
{
    private MockClock $clock;

    private Journal $journal;

    protected function setUp(): void
    {
        $this->clock = new MockClock(new DateTimeImmutable('2028-02-01 12:00:00 UTC'));
        $this->journal = new Journal(new InMemoryActivityLog(), $this->clock, past: null);
    }

    private function record(string $key, string $verb, string $at, int $quantity = 1, string $member = 'member:44'): void
    {
        $this->journal->record(Activity::of($key, $member, $verb, new DateTimeImmutable($at), 'book:b', $quantity));
    }

    public function testABooksGoalCountsTheBooksFinishedThatYear(): void
    {
        $this->record('a', ReadingVerbs::FINISHED, '2026-12-31 23:59:59 UTC');
        $this->record('b', ReadingVerbs::FINISHED, '2027-01-01 00:00:00 UTC');
        $this->record('c', ReadingVerbs::FINISHED, '2027-05-01 00:00:00 UTC');
        $this->record('d', ReadingVerbs::FINISHED, '2027-05-01 00:00:00 UTC', member: 'member:45');
        $this->record('e', ReadingVerbs::READ, '2027-05-01 00:00:00 UTC', 300);
        $this->record('f', ReadingVerbs::FINISHED, '2028-01-01 00:00:00 UTC');

        $progress = new ReadingGoals($this->journal, $this->clock)->progress('member:44', ReadingGoal::books(2027, 4));

        self::assertSame(2, $progress->done);
        self::assertSame(4, $progress->target);
        self::assertFalse($progress->isReached());
        self::assertSame(2, $progress->remaining());
        self::assertSame(50, $progress->percent());
    }

    public function testAnAmountGoalTotalsTheAmountRead(): void
    {
        $this->record('a', ReadingVerbs::READ, '2027-02-01 00:00:00 UTC', 120);
        $this->record('b', ReadingVerbs::READ, '2027-03-01 00:00:00 UTC', 80);
        $this->record('c', ReadingVerbs::FINISHED, '2027-03-01 00:00:00 UTC');

        $goal = ReadingGoal::amount(2027, 150, ReadingUnit::Pages);
        $progress = new ReadingGoals($this->journal, $this->clock)->progress('member:44', $goal);

        self::assertSame(ReadingVerbs::READ, $goal->verb());
        self::assertSame(ReadingUnit::Pages, $goal->unit);
        self::assertSame(200, $progress->done);
        self::assertTrue($progress->isReached());
        self::assertSame(0, $progress->remaining());
        self::assertSame(100, $progress->percent());
    }

    public function testChangingTheTargetKeepsWhatIsDone(): void
    {
        $this->record('a', ReadingVerbs::FINISHED, '2027-02-01 00:00:00 UTC');
        $goals = new ReadingGoals($this->journal, $this->clock);
        $goal = ReadingGoal::books(2027, 12);
        $lowered = $goal->withTarget(1);

        self::assertSame(2027, $lowered->year);
        self::assertNull($lowered->unit);
        self::assertSame(ReadingVerbs::FINISHED, $lowered->verb());
        self::assertSame(1, $goals->progress('member:44', $goal)->done);
        self::assertTrue($goals->progress('member:44', $lowered)->isReached());
        self::assertSame(ReadingUnit::Minutes, ReadingGoal::amount(2027, 10, ReadingUnit::Minutes)->withTarget(20)->unit);
    }

    public function testTheYearIsReadInTheSiteTimezone(): void
    {
        $this->record('a', ReadingVerbs::FINISHED, '2027-01-01 03:00:00 UTC'); // 31 December in Toronto
        $this->record('b', ReadingVerbs::FINISHED, '2028-01-01 03:00:00 UTC'); // still 2027 in Toronto

        $progress = new ReadingGoals($this->journal, $this->clock, new DateTimeZone('America/Toronto'))->progress('member:44', ReadingGoal::books(2027, 1));

        self::assertSame(1, $progress->done);
    }

    public function testTheYearIsReadInUtcWithoutATimezone(): void
    {
        $this->record('a', ReadingVerbs::FINISHED, '2027-01-01 03:00:00 UTC'); // 31 December in Toronto
        $this->record('b', ReadingVerbs::FINISHED, '2028-01-01 03:00:00 UTC'); // still 2027 in Toronto

        $goal = ReadingGoal::books(2027, 1);

        self::assertSame(1, new ReadingGoals($this->journal, $this->clock)->progress('member:44', $goal)->done);
        self::assertSame(1, new ReadingGoals($this->journal, $this->clock, new DateTimeZone('America/Toronto'))->progress('member:44', $goal)->done);

        $this->journal->record(Activity::of('c', 'member:44', ReadingVerbs::FINISHED, new DateTimeImmutable('2027-01-01 02:00:00 UTC'), 'book:b'));

        self::assertSame(2, new ReadingGoals($this->journal, $this->clock)->progress('member:44', $goal)->done);
        self::assertSame(1, new ReadingGoals($this->journal, $this->clock, new DateTimeZone('America/Toronto'))->progress('member:44', $goal)->done);
    }

    public function testTheEvenPaceIsNeverBelowZeroBeforeTheYear(): void
    {
        $goals = new ReadingGoals($this->journal, $this->clock);
        $goal = ReadingGoal::books(2027, ReadingGoal::MAX_TARGET);

        $this->clock->modify('2026-06-01 00:00:00 UTC');
        self::assertSame(0, $goals->progress('member:44', $goal)->expected);

        $this->clock->modify('2027-01-01 00:00:00 UTC');
        self::assertSame(0, $goals->progress('member:44', $goal)->expected);
    }

    public function testTheEvenPaceFollowsTheClock(): void
    {
        $goals = new ReadingGoals($this->journal, $this->clock);
        $goal = ReadingGoal::books(2027, 365);

        $this->clock->modify('2026-12-31 23:59:59 UTC');
        self::assertSame(0, $goals->progress('member:44', $goal)->expected);

        $this->clock->modify('2027-01-01 00:00:00 UTC');
        self::assertSame(0, $goals->progress('member:44', $goal)->expected);

        $this->clock->modify('2027-01-11 00:00:00 UTC');
        self::assertSame(10, $goals->progress('member:44', $goal)->expected);
        self::assertSame(-10, $goals->progress('member:44', $goal)->ahead());

        $this->clock->modify('2027-12-31 23:59:59 UTC');
        self::assertSame(364, $goals->progress('member:44', $goal)->expected);

        $this->clock->modify('2028-01-01 00:00:00 UTC');
        self::assertSame(365, $goals->progress('member:44', $goal)->expected);

        $this->clock->modify('2029-06-01 00:00:00 UTC');
        self::assertSame(365, $goals->progress('member:44', $goal)->expected);
    }

    public function testProgressFigures(): void
    {
        $progress = new GoalProgress(7, 3, 2);

        self::assertTrue($progress->isReached());
        self::assertSame(0, $progress->remaining());
        self::assertSame(100, $progress->percent());
        self::assertSame(5, $progress->ahead());
        self::assertTrue(new GoalProgress(3, 3, 0)->isReached());
        self::assertFalse(new GoalProgress(2, 3, 0)->isReached());
        self::assertSame(66, new GoalProgress(2, 3, 0)->percent());
        self::assertSame(1, new GoalProgress(2, 3, 0)->remaining());
        self::assertSame(0, new GoalProgress(0, 3, 0)->percent());
    }

    public function testTheReaderIsAResourceReference(): void
    {
        try {
            new ReadingGoals($this->journal, $this->clock)->progress('reader44', ReadingGoal::books(2027, 1));
            self::fail('A reader without a kind passed.');
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertSame('The reader "reader44" is not a resource reference such as "member:44".', $invalidReadingQuest->getMessage());
            self::assertInstanceOf(InvalidResource::class, $invalidReadingQuest->getPrevious());
        }
    }

    public function testTheBoundsOfAGoal(): void
    {
        self::assertSame(1970, ReadingGoal::books(1970, 1)->year);
        self::assertSame(9998, ReadingGoal::books(9998, ReadingGoal::MAX_TARGET)->year);
        self::assertSame(1_000_000_000, ReadingGoal::books(2027, ReadingGoal::MAX_TARGET)->target);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function badGoals(): iterable
    {
        yield 'year before' => [1969, 1, 'A goal is for a year from 1970 to 9998; 1969 is not.'];
        yield 'year after' => [9999, 1, 'A goal is for a year from 1970 to 9998; 9999 is not.'];
        yield 'no target' => [2027, 0, 'A goal asks for 1 to 1000000000; 0 is not.'];
        yield 'target beyond' => [2027, ReadingGoal::MAX_TARGET + 1, 'A goal asks for 1 to 1000000000; 1000000001 is not.'];
    }

    #[DataProvider('badGoals')]
    public function testItRefusesAGoalOutOfBounds(int $year, int $target, string $message): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains($message);

        ReadingGoal::amount($year, $target, ReadingUnit::Pages);
    }

    public function testChangingTheTargetIsChecked(): void
    {
        $this->expectException(InvalidReadingQuest::class);

        ReadingGoal::books(2027, 3)->withTarget(0);
    }
}

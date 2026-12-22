<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Application\View\DayCount;
use Tilttek\PlayInsightsBundle\Application\View\LevelDropOff;
use Tilttek\PlayInsightsBundle\Application\View\StepCompletion;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;

#[CoversClass(PlayInsights::class)]
#[CoversClass(StepCompletion::class)]
#[CoversClass(LevelDropOff::class)]
#[CoversClass(DayCount::class)]
final class PlayInsightsTest extends TestCase
{
    private const string ZONE = 'America/Toronto';

    private PlayRecorder $recorder;

    private PlayInsights $insights;

    #[Override]
    protected function setUp(): void
    {
        $store = new InMemoryTallyStore();
        $this->recorder = new PlayRecorder($store, new MockClock('2026-01-01', 'UTC'), new DateTimeZone(self::ZONE));
        $this->insights = new PlayInsights($store, new DateTimeZone(self::ZONE));
    }

    public function testTheStepsAreSummedOverThePeriodByQuestThenStep(): void
    {
        foreach (['10', '11', '12'] as $day) {
            $this->recorder->stepStarted('hunt', 'track', $this->at($day));
            $this->recorder->stepStarted('hunt', 'lair', $this->at($day));
        }

        $this->recorder->stepSucceeded('hunt', 'track', $this->at('11'));
        $this->recorder->stepFailed('hunt', 'lair', $this->at('11'));
        $this->recorder->stepSucceeded('hunt', 'lair', $this->at('12'));
        $this->recorder->stepStarted('escort', 'gate', $this->at('11'));
        $this->recorder->stepStarted('hunt', 'track', $this->at('13'));
        // Steps first counted on a later day, before the others in quest and step order.
        $this->recorder->stepFailed('ab', 'c', $this->at('12'));
        $this->recorder->stepFailed('a', 'bc', $this->at('12'));
        $this->recorder->stepFailed('a', 'z', $this->at('12'));
        $this->recorder->stepFailed('b', 'a', $this->at('12'));

        self::assertEquals([
            new StepCompletion('a', 'bc', 0, 0, 1),
            new StepCompletion('a', 'z', 0, 0, 1),
            new StepCompletion('ab', 'c', 0, 0, 1),
            new StepCompletion('b', 'a', 0, 0, 1),
            new StepCompletion('escort', 'gate', 1, 0, 0),
            new StepCompletion('hunt', 'lair', 2, 1, 1),
            new StepCompletion('hunt', 'track', 2, 1, 0),
        ], $this->insights->stepCompletion($this->period('11', '13')));
    }

    public function testTheSuccessRateOfAStep(): void
    {
        self::assertSame(0.25, new StepCompletion('q', 's', 4, 1, 2)->successRate());
        self::assertNull(new StepCompletion('q', 's', 0, 1)->successRate());
    }

    public function testTheBadgesByDayThenBadge(): void
    {
        $this->recorder->badgeUnlocked('second', $this->at('11'));
        $this->recorder->badgeUnlocked('first', $this->at('11'));
        $this->recorder->badgeUnlocked('first', $this->at('11'));
        $this->recorder->badgeUnlocked('first', $this->at('10'));
        $this->recorder->badgeUnlocked('first', $this->at('12'));
        $this->recorder->badgeUnlocked('second', $this->at('10'));

        self::assertEquals([
            new DayCount('2026-12-10', 'first', 1),
            new DayCount('2026-12-10', 'second', 1),
            new DayCount('2026-12-11', 'first', 2),
            new DayCount('2026-12-11', 'second', 1),
        ], $this->insights->badgesByDay($this->period('10', '12')));
    }

    public function testTheDiceRolledTheMostFirstThenByType(): void
    {
        $this->recorder->diceRolled('d6', 3, $this->at('10'));
        $this->recorder->diceRolled('d6', 2, $this->at('11'));
        $this->recorder->diceRolled('d20', 1, $this->at('11'));
        $this->recorder->diceRolled('d10', 5, $this->at('11'));
        $this->recorder->diceRolled('d4', 1, $this->at('11'));
        $this->recorder->diceRolled('d8', 9, $this->at('12'));

        self::assertSame(['d10' => 5, 'd6' => 5, 'd20' => 1, 'd4' => 1], $this->insights->diceRolled($this->period('10', '12')));
    }

    public function testTheDropOffOfEachLevelIsWhoReachedItLessWhoReachedTheNext(): void
    {
        foreach ([1, 1, 1, 1, 2, 2, 2, 3] as $level) {
            $this->recorder->levelReached('warrior', $level, $this->at('11'));
        }

        // More reached level 5 than level 4 in the period: those who were at level 4 before it.
        foreach ([4, 5, 5] as $level) {
            $this->recorder->levelReached('mage', $level, $this->at('10'));
        }

        $this->recorder->levelReached('mage', 2, $this->at('10'));
        $this->recorder->levelReached('warrior', 9, $this->at('13'));
        // A level counted again on a later day, a lower level and a track before the others, both first counted later.
        $this->recorder->levelReached('mage', 5, $this->at('12'));
        $this->recorder->levelReached('mage', 3, $this->at('12'));
        $this->recorder->levelReached('bard', 1, $this->at('12'));

        self::assertEquals([
            new LevelDropOff('bard', 1, 1, 1),
            new LevelDropOff('mage', 2, 1, 0),
            new LevelDropOff('mage', 3, 1, 0),
            new LevelDropOff('mage', 4, 1, 0),
            new LevelDropOff('mage', 5, 3, 3),
            new LevelDropOff('warrior', 1, 4, 1),
            new LevelDropOff('warrior', 2, 3, 2),
            new LevelDropOff('warrior', 3, 1, 1),
        ], $this->insights->levelDropOff($this->period('10', '13')));
    }

    public function testTheDaysOfAPeriodInTheTimeZone(): void
    {
        self::assertSame(['2026-12-10', '2026-12-11'], $this->insights->days($this->period('10', '12')));
        // From 23:00 UTC on the 9th, already the evening of the 9th in Toronto, to the very end of the 10th there.
        self::assertSame(['2026-12-09', '2026-12-10'], $this->insights->days(new Period(
            new DateTimeImmutable('2026-12-09 23:00', new DateTimeZone('UTC')),
            new DateTimeImmutable('2026-12-11 05:00', new DateTimeZone('UTC')),
        )));
        self::assertSame(['2026-12-10'], $this->insights->days(new Period($this->at('10'), $this->at('10')->modify('+1 second'))));
    }

    /**
     * Noon on a day of December 2026, in Toronto.
     */
    private function at(string $day): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-'.$day.' 12:00', new DateTimeZone(self::ZONE));
    }

    /**
     * From the start of the first day to the start of the last, which is left out.
     */
    private function period(string $first, string $end): Period
    {
        return new Period(new DateTimeImmutable('2026-12-'.$first, new DateTimeZone(self::ZONE)), new DateTimeImmutable('2026-12-'.$end, new DateTimeZone(self::ZONE)));
    }

    public function testTheLastDayIsRightWhereTheClocksChangeAtMidnight(): void
    {
        $zone = new DateTimeZone('America/Havana');
        $insights = new PlayInsights(new InMemoryTallyStore(), $zone);

        self::assertSame(['2026-03-07'], $insights->days(new Period(new DateTimeImmutable('2026-03-07', $zone), new DateTimeImmutable('2026-03-08', $zone))));
    }
}

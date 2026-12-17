<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use Phil\ReportingBundle\Domain\ValueObject\Series;
use Phil\ReportingBundle\Domain\ValueObject\SeriesSet;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\BadgesByDaySeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\DiceRolledSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\LevelDropOffSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\QuestStepsSeries;

#[CoversClass(QuestStepsSeries::class)]
#[CoversClass(BadgesByDaySeries::class)]
#[CoversClass(LevelDropOffSeries::class)]
#[CoversClass(DiceRolledSeries::class)]
final class SeriesTest extends TestCase
{
    private PlayRecorder $recorder;

    private PlayInsights $insights;

    #[Override]
    protected function setUp(): void
    {
        $store = new InMemoryTallyStore();
        $this->recorder = new PlayRecorder($store, new MockClock('2026-12-10 12:00', 'UTC'), new DateTimeZone('UTC'));
        $this->insights = new PlayInsights($store, new DateTimeZone('UTC'));
    }

    public function testTheKeysAndTitles(): void
    {
        self::assertSame(
            ['tilttek_play_insights.quest_steps', 'tilttek_play_insights.badges_by_day', 'tilttek_play_insights.level_drop_off', 'tilttek_play_insights.dice_rolled'],
            [QuestStepsSeries::key(), BadgesByDaySeries::key(), LevelDropOffSeries::key(), DiceRolledSeries::key()],
        );
        self::assertSame(
            ['Quest steps', 'Badges unlocked by day', 'Drop-off by level', 'Dice rolled by type'],
            [new QuestStepsSeries($this->insights)->title(), new BadgesByDaySeries($this->insights)->title(), new LevelDropOffSeries($this->insights)->title(), new DiceRolledSeries($this->insights)->title()],
        );
    }

    public function testTheQuestSteps(): void
    {
        $this->recorder->stepStarted('hunt', 'lair');
        $this->recorder->stepStarted('hunt', 'lair');
        $this->recorder->stepSucceeded('hunt', 'lair');
        $this->recorder->stepFailed('hunt', 'track');

        self::assertSame([
            'labels' => ['hunt › lair', 'hunt › track'],
            'Started' => [2.0, 0.0],
            'Succeeded' => [1.0, 0.0],
            'Failed' => [0.0, 1.0],
        ], $this->table(new QuestStepsSeries($this->insights)->series($this->period(1))));
    }

    public function testPastFiveHundredStepsTheMostStartedAreKeptInTheirOrder(): void
    {
        for ($step = 0; $step <= SeriesSet::MAX_LABELS; ++$step) {
            $this->recorder->stepStarted('q', \sprintf('s%03d', $step));
        }

        $this->recorder->stepStarted('q', 's250');
        $this->recorder->stepStarted('q', 's500');

        $labels = new QuestStepsSeries($this->insights)->series($this->period(1))->labels;

        self::assertCount(SeriesSet::MAX_LABELS, $labels);
        self::assertSame(['q › s000', 'q › s001'], \array_slice($labels, 0, 2));
        self::assertSame(['q › s250', 'q › s251'], \array_slice($labels, 250, 2));
        self::assertSame('q › s500', $labels[SeriesSet::MAX_LABELS - 1]);
    }

    public function testTheBadgesOfEachDayADayWithoutOneAtZero(): void
    {
        $this->recorder->badgeUnlocked('second');
        $this->recorder->badgeUnlocked('first', new DateTimeImmutable('2026-12-11 10:00'));
        $this->recorder->badgeUnlocked('first', new DateTimeImmutable('2026-12-12 10:00'));

        self::assertSame([
            'labels' => ['2026-12-10', '2026-12-11', '2026-12-12'],
            'first' => [0.0, 1.0, 1.0],
            'second' => [1.0, 0.0, 0.0],
        ], $this->table(new BadgesByDaySeries($this->insights)->series($this->period(3))));
    }

    public function testPastTwentyFourBadgesTheOthersAreSummed(): void
    {
        for ($badge = 1; $badge <= 26; ++$badge) {
            for ($i = 0; $i < 30 - $badge; ++$i) {
                $this->recorder->badgeUnlocked(\sprintf('b%02d', $badge));
            }
        }

        $this->recorder->badgeUnlocked('b25', new DateTimeImmutable('2026-12-11 10:00'));

        $series = new BadgesByDaySeries($this->insights)->series($this->period(2))->series;

        self::assertCount(SeriesSet::MAX_SERIES, $series);
        self::assertSame(['b01', 'b02'], [$series[0]->label, $series[1]->label]);
        self::assertSame('b23', $series[22]->label);
        self::assertSame(BadgesByDaySeries::OTHERS, $series[23]->label);
        // b24, b25 and b26: 6, 5 and 4 on the 10th, and one b25 on the 11th.
        self::assertSame([15.0, 1.0], $series[23]->values);
    }

    public function testTwentyFourBadgesKeepTheirOwnSeries(): void
    {
        for ($badge = 1; $badge <= SeriesSet::MAX_SERIES; ++$badge) {
            $this->recorder->badgeUnlocked((string) (100 + $badge));
        }

        $series = new BadgesByDaySeries($this->insights)->series($this->period(1))->series;

        self::assertSame(array_map(strval(...), range(101, 124)), array_map(static fn (Series $one): string => $one->label, $series));
    }

    public function testPastTwentyFourNumberedBadgesKeepTheirNames(): void
    {
        for ($badge = 1; $badge <= SeriesSet::MAX_SERIES + 1; ++$badge) {
            $this->recorder->badgeUnlocked((string) (100 + $badge));
        }

        $labels = array_map(static fn (Series $one): string => $one->label, new BadgesByDaySeries($this->insights)->series($this->period(1))->series);

        self::assertSame([...array_map(strval(...), range(101, 123)), BadgesByDaySeries::OTHERS], $labels);
    }

    public function testTheDropOffByLevel(): void
    {
        $this->recorder->levelReached('warrior', 1);
        $this->recorder->levelReached('warrior', 1);
        $this->recorder->levelReached('warrior', 2);

        self::assertSame([
            'labels' => ['warrior · 1', 'warrior · 2'],
            'Reached' => [2.0, 1.0],
            'Went no further' => [1.0, 1.0],
        ], $this->table(new LevelDropOffSeries($this->insights)->series($this->period(1))));
    }

    public function testTheFirstFiveHundredLevelsAreKept(): void
    {
        for ($level = 1; $level <= SeriesSet::MAX_LABELS + 1; ++$level) {
            $this->recorder->levelReached('t', $level);
        }

        $labels = new LevelDropOffSeries($this->insights)->series($this->period(1))->labels;

        self::assertCount(SeriesSet::MAX_LABELS, $labels);
        self::assertSame('t · 500', $labels[SeriesSet::MAX_LABELS - 1]);
    }

    public function testTheDiceTheMostRolledFirst(): void
    {
        $this->recorder->diceRolled('d6', 3);
        $this->recorder->diceRolled('d20', 4);
        $this->recorder->diceRolled('100');

        self::assertSame([
            'labels' => ['d20', 'd6', '100'],
            'Dice' => [4.0, 3.0, 1.0],
        ], $this->table(new DiceRolledSeries($this->insights)->series($this->period(1))));
    }

    public function testTheFirstFiveHundredTypesOfDiceAreKept(): void
    {
        for ($die = 0; $die <= SeriesSet::MAX_LABELS; ++$die) {
            $this->recorder->diceRolled(\sprintf('d%03d', $die), 1000 - $die);
        }

        $labels = new DiceRolledSeries($this->insights)->series($this->period(1))->labels;

        self::assertCount(SeriesSet::MAX_LABELS, $labels);
        self::assertSame('d499', $labels[SeriesSet::MAX_LABELS - 1]);
    }

    /**
     * @return array<string, list<string|float|null>>
     */
    private function table(SeriesSet $set): array
    {
        return ['labels' => $set->labels, ...array_merge(...array_map(static fn (Series $series): array => [$series->label => $series->values], $set->series))];
    }

    private function period(int $days): Period
    {
        $start = new DateTimeImmutable('2026-12-10', new DateTimeZone('UTC'));

        return new Period($start, $start->modify(\sprintf('+%d days', $days)));
    }
}

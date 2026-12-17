<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Tests\Unit;

use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignStats\Attendance;
use Tilttek\CampaignStats\CampaignStatistics;
use Tilttek\CampaignStats\CampaignSummary;
use Tilttek\CampaignStats\Contract\CampaignSource;
use Tilttek\CampaignStats\DiceSummary;
use Tilttek\CampaignStats\Exception\InvalidCampaignStats;
use Tilttek\CampaignStats\Exception\PrivateLuck;
use Tilttek\CampaignStats\Milestone;
use Tilttek\CampaignStats\MilestoneKind;
use Tilttek\CampaignStats\Period;
use Tilttek\CampaignStats\Roll;
use Tilttek\CampaignStats\Session;
use Tilttek\CampaignStats\Store\InMemoryCampaignSource;

#[CoversClass(CampaignStatistics::class)]
#[CoversClass(CampaignSummary::class)]
#[CoversClass(Attendance::class)]
#[CoversClass(InMemoryCampaignSource::class)]
final class CampaignStatisticsTest extends TestCase
{
    public function testTheSummaryTellsTheCampaignInNumbers(): void
    {
        $summary = new CampaignStatistics($this->campaign())->summary('ember');

        self::assertSame('ember', $summary->campaign);
        self::assertNull($summary->period);
        self::assertSame(4, $summary->held);
        self::assertSame(1, $summary->cancelled);
        self::assertSame(240 + 180 + 200, $summary->minutes);
        self::assertSame(1, $summary->withoutLength);
        self::assertSame(206, $summary->averageMinutes());
        self::assertEquals(new DateTimeImmutable('2026-09-05 19:00 UTC'), $summary->firstSession);
        self::assertEquals(new DateTimeImmutable('2026-10-17 19:00 UTC'), $summary->lastSession);
        self::assertFalse($summary->truncated);
        self::assertSame(4, $summary->dice?->rolls());
    }

    public function testAttendanceGoesFromTheMostSessionsThenByIdentifier(): void
    {
        $summary = new CampaignStatistics($this->campaign())->summary('ember');

        self::assertSame(
            [['ana', 4, 4], ['10', 2, 4], ['9', 2, 4], ['bo', 2, 4], ['cy', 1, 4]],
            array_map(static fn (Attendance $attendance): array => [$attendance->player, $attendance->attended, $attendance->held], $summary->attendance),
        );
        self::assertSame(1.0, $summary->attendanceOf('ana')?->rate());
        self::assertSame(0.25, $summary->attendanceOf('cy')?->rate());
        self::assertSame('10', $summary->attendanceOf('10')?->player);
        self::assertNull($summary->attendanceOf('dee'));
    }

    public function testMilestonesComeInTheOrderTheyWereReached(): void
    {
        $summary = new CampaignStatistics($this->campaign())->summary('ember');

        self::assertSame(
            ['The caravan sets out', 'Ana reached level 2', 'Bo reached level 2', 'The bridge held'],
            array_map(static fn (Milestone $milestone): string => $milestone->label, $summary->milestones),
        );
        self::assertSame(['Ana reached level 2', 'Bo reached level 2'], array_map(static fn (Milestone $milestone): string => $milestone->label, $summary->milestonesOf(MilestoneKind::Level)));
        self::assertSame([0 => 'The bridge held'], array_map(static fn (Milestone $milestone): string => $milestone->label, $summary->milestonesOf(MilestoneKind::Highlight)));
    }

    public function testThePeriodNarrowsEverySource(): void
    {
        $period = Period::between(new DateTimeImmutable('2026-10-01 00:00 UTC'), new DateTimeImmutable('2026-10-31 23:59 UTC'));
        $summary = new CampaignStatistics($this->campaign())->summary('ember', $period);

        self::assertSame($period, $summary->period);
        self::assertSame(2, $summary->held);
        self::assertSame(1, $summary->cancelled);
        self::assertSame(200, $summary->minutes);
        self::assertSame(['The bridge held'], array_map(static fn (Milestone $milestone): string => $milestone->label, $summary->milestones));
        self::assertNull($summary->dice);
        self::assertSame(2, $summary->attendanceOf('ana')?->held);
    }

    public function testASessionReportedTwiceCountsOnce(): void
    {
        $on = new DateTimeImmutable('2026-12-09 19:00 UTC');
        $source = new InMemoryCampaignSource()
            ->addSession('c', Session::held('s-1', $on, 120, ['ana']))
            ->addSession('c', Session::held('s-1', $on, 90, ['ana', 'bo']))
            ->addSession('c', Session::cancelled('s-2', $on))
            ->addSession('c', Session::cancelled('s-2', $on));
        $summary = new CampaignStatistics($source)->summary('c');

        self::assertSame([1, 1, 120], [$summary->held, $summary->cancelled, $summary->minutes]);
        self::assertSame(1, $summary->attendanceOf('ana')?->attended);
        self::assertNull($summary->attendanceOf('bo'));
    }

    public function testOfTwoSessionsAtTheSameMomentTheFirstYieldedDatesTheCampaign(): void
    {
        $here = new DateTimeImmutable('2026-12-09 19:00 America/Toronto');
        $there = new DateTimeImmutable('2026-12-10 00:00 UTC');
        $source = new InMemoryCampaignSource()
            ->addSession('c', Session::held('s-1', $here, 60, []))
            ->addSession('c', Session::held('s-2', $there, 60, []));
        $summary = new CampaignStatistics($source)->summary('c');

        self::assertSame($here, $summary->firstSession);
        self::assertSame($here, $summary->lastSession);
    }

    public function testAnEmptyCampaignHasNoFigure(): void
    {
        $summary = new CampaignStatistics(new InMemoryCampaignSource())->summary('none');

        self::assertSame([0, 0, 0, 0], [$summary->held, $summary->cancelled, $summary->minutes, $summary->withoutLength]);
        self::assertNull($summary->averageMinutes());
        self::assertNull($summary->firstSession);
        self::assertNull($summary->lastSession);
        self::assertSame([], $summary->attendance);
        self::assertSame([], $summary->milestones);
        self::assertSame([], $summary->dice?->dice);
        self::assertFalse($summary->truncated);
    }

    public function testSessionsWithoutLengthGiveNoAverage(): void
    {
        $source = new InMemoryCampaignSource()->addSession('c', Session::held('s', new DateTimeImmutable(), null, []));
        $summary = new CampaignStatistics($source)->summary('c');

        self::assertSame([1, 1, 0], [$summary->held, $summary->withoutLength, $summary->minutes]);
        self::assertNull($summary->averageMinutes());
    }

    public function testEachSourceIsReadUpToItsBound(): void
    {
        $at = new DateTimeImmutable('2026-12-09 UTC');
        $source = new InMemoryCampaignSource();

        for ($n = 1; $n <= 3; ++$n) {
            $source->addSession('c', Session::held('s-'.$n, $at, 60, []))
                ->addMilestone('c', new Milestone(MilestoneKind::Story, 'Step '.$n, $at))
                ->addRoll('c', $at, new Roll('p-'.$n, 6, $n));
        }

        $exact = new CampaignStatistics($source, 3)->summary('c');
        self::assertFalse($exact->truncated);
        self::assertSame([3, 3, 3], [$exact->held, \count($exact->milestones), $exact->dice?->rolls()]);

        $short = new CampaignStatistics($source, 2)->summary('c');
        self::assertTrue($short->truncated);
        self::assertSame([2, 2, 0], [$short->held, \count($short->milestones), $short->dice?->rolls()]);

        foreach (['sessions', 'milestones', 'rolls'] as $longer) {
            self::assertTrue(new CampaignStatistics($this->longer($longer, $at), 1)->summary('c')->truncated, $longer);
        }
    }

    public function testTheBoundIsOneToTenThousand(): void
    {
        self::assertSame(10_000, CampaignStatistics::MAX_READ);
        self::assertSame(0, new CampaignStatistics(new InMemoryCampaignSource(), 10_000)->summary('c')->held);

        foreach ([0, 10_001] as $bound) {
            try {
                new CampaignStatistics(new InMemoryCampaignSource(), $bound);
                self::fail('The bound was accepted.');
            } catch (InvalidCampaignStats $exception) {
                self::assertSame('The items read from a source is 1 to 10000, not '.$bound.'.', $exception->getMessage());
            }
        }
    }

    public function testTheDefaultBoundReadsTenThousandItems(): void
    {
        $source = new class implements CampaignSource {
            public function sessions(string $campaign, ?Period $period): iterable
            {
                $on = new DateTimeImmutable('2026-12-09 UTC');

                for ($n = 0; $n <= CampaignStatistics::MAX_READ; ++$n) {
                    yield Session::cancelled('s-'.$n, $on);
                }
            }

            public function milestones(string $campaign, ?Period $period): iterable
            {
                return [];
            }

            public function rolls(string $campaign, ?Period $period): iterable
            {
                return [];
            }
        };

        $summary = new CampaignStatistics($source)->summary('c');

        self::assertSame(10_000, $summary->cancelled);
        self::assertTrue($summary->truncated);
    }

    public function testACampaignIsAnIdentifier(): void
    {
        $this->expectException(InvalidCampaignStats::class);
        $this->expectExceptionMessageIsOrContains('A campaign is 1 to 128 printable ASCII characters without spaces.');
        new CampaignStatistics(new InMemoryCampaignSource())->summary('the campaign');
    }

    public function testThePlayerSeesTheirOwnLuck(): void
    {
        $luck = new CampaignStatistics($this->campaign())->luckOf('ember', 'ana', 'ana');

        self::assertSame(2, $luck->rolls());
        $d20 = $luck->die(20);
        self::assertNotNull($d20);
        self::assertSame([1, 1], [$d20->highest, $d20->lowest]);

        $period = Period::between(new DateTimeImmutable('2026-10-01 UTC'), new DateTimeImmutable('2026-10-31 UTC'));
        self::assertSame(1, new CampaignStatistics($this->campaign())->luckOf('ember', 'ana', 'ana', $period)->rolls());
        self::assertSame(0, new CampaignStatistics($this->campaign())->luckOf('ember', 'dee', 'dee')->rolls());
    }

    public function testNobodyElseSeesAPlayersLuck(): void
    {
        $this->expectException(PrivateLuck::class);
        $this->expectExceptionMessageIsOrContains('The luck of the player "ana" is visible to that player alone.');
        new CampaignStatistics($this->campaign())->luckOf('ember', 'bo', 'ana');
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function badLuckRequests(): iterable
    {
        yield 'campaign' => ['the campaign', 'ana', 'ana', 'A campaign is'];
        yield 'viewer' => ['ember', 'an a', 'ana', 'A viewer is'];
        yield 'player' => ['ember', 'ana', 'an a', 'A player is'];
    }

    #[DataProvider('badLuckRequests')]
    public function testTheLuckRequestIsChecked(string $campaign, string $viewer, string $player, string $message): void
    {
        $this->expectException(InvalidCampaignStats::class);
        $this->expectExceptionMessageIsOrContains($message);
        new CampaignStatistics($this->campaign())->luckOf($campaign, $viewer, $player);
    }

    public function testTheStoreRefusesABadCampaign(): void
    {
        $store = new InMemoryCampaignSource();
        $on = new DateTimeImmutable();

        foreach ([
            static fn (): InMemoryCampaignSource => $store->addSession('', Session::cancelled('s', $on)),
            static fn (): InMemoryCampaignSource => $store->addMilestone('', new Milestone(MilestoneKind::Story, 'Arc', $on)),
            static fn (): InMemoryCampaignSource => $store->addRoll('', $on, new Roll('ana', 6, 1)),
        ] as $add) {
            try {
                $add();
                self::fail('The campaign was accepted.');
            } catch (InvalidCampaignStats $exception) {
                self::assertSame('A campaign is 1 to 128 printable ASCII characters without spaces.', $exception->getMessage());
            }
        }
    }

    public function testTheTableDiceLeaveNoPlayerOut(): void
    {
        $dice = new CampaignStatistics($this->campaign())->summary('ember')->dice;

        self::assertInstanceOf(DiceSummary::class, $dice);
        self::assertSame(4, $dice->die(20)?->rolls);
        self::assertNull($dice->die(6), 'Bo alone rolled the d6.');
    }

    public function testOverlappingPeriodsTellNoPlayersRoll(): void
    {
        $statistics = new CampaignStatistics($this->campaign());
        $first = Period::between(new DateTimeImmutable('2026-09-01 UTC'), new DateTimeImmutable('2026-09-30 UTC'));
        $wider = Period::between(new DateTimeImmutable('2026-09-01 UTC'), new DateTimeImmutable('2026-10-31 UTC'));

        self::assertNull($statistics->summary('ember', $first)->dice);
        self::assertNull($statistics->summary('ember', $wider)->dice);
    }

    public function testTheRollsAreNotReadOverAPeriod(): void
    {
        $source = new class implements CampaignSource {
            public function sessions(string $campaign, ?Period $period): iterable
            {
                return [];
            }

            public function milestones(string $campaign, ?Period $period): iterable
            {
                return [];
            }

            public function rolls(string $campaign, ?Period $period): iterable
            {
                throw new LogicException('The rolls were read.');
            }
        };
        $period = Period::between(new DateTimeImmutable('2026-09-01 UTC'), new DateTimeImmutable('2026-09-30 UTC'));

        $summary = new CampaignStatistics($source)->summary('c', $period);

        self::assertNull($summary->dice);
        self::assertFalse($summary->truncated);
    }

    private function campaign(): InMemoryCampaignSource
    {
        $september = new DateTimeImmutable('2026-09-05 19:00 UTC');
        $later = new DateTimeImmutable('2026-09-19 19:00 UTC');
        $october = new DateTimeImmutable('2026-10-03 19:00 UTC');
        $cancelled = new DateTimeImmutable('2026-10-10 19:00 UTC');
        $last = new DateTimeImmutable('2026-10-17 19:00 UTC');

        return new InMemoryCampaignSource()
            ->addSession('ember', Session::held('s-3', $october, 200, ['ana', '9', '10']))
            ->addSession('ember', Session::held('s-1', $september, 240, ['ana', 'bo', 'cy']))
            ->addSession('ember', Session::cancelled('s-4', $cancelled))
            ->addSession('ember', Session::held('s-5', $last, null, ['ana', '10', '9']))
            ->addSession('ember', Session::held('s-2', $later, 180, ['bo', 'ana']))
            ->addSession('other', Session::held('o-1', $later, 60, ['dee']))
            ->addMilestone('ember', new Milestone(MilestoneKind::Level, 'Ana reached level 2', $later, 's-2'))
            ->addMilestone('ember', new Milestone(MilestoneKind::Highlight, 'The bridge held', $october, 's-3'))
            ->addMilestone('ember', new Milestone(MilestoneKind::Story, 'The caravan sets out', $september, 's-1'))
            ->addMilestone('ember', new Milestone(MilestoneKind::Level, 'Bo reached level 2', $later, 's-2'))
            ->addRoll('ember', $september, new Roll('ana', 20, 20))
            ->addRoll('ember', $later, new Roll('bo', 20, 7))
            ->addRoll('ember', $october, new Roll('ana', 20, 1))
            ->addRoll('ember', $later, new Roll('bo', 6, 4))
            ->addRoll('ember', $later, new Roll('cy', 20, 12))
            ->addRoll('other', $later, new Roll('ana', 20, 20));
    }

    private function longer(string $source, DateTimeImmutable $at): InMemoryCampaignSource
    {
        $store = new InMemoryCampaignSource();

        for ($n = 1; $n <= 2; ++$n) {
            match ($source) {
                'sessions' => $store->addSession('c', Session::cancelled('s-'.$n, $at)),
                'milestones' => $store->addMilestone('c', new Milestone(MilestoneKind::Story, 'Step', $at)),
                default => $store->addRoll('c', $at, new Roll('ana', 6, 1)),
            };
        }

        return $store;
    }
}

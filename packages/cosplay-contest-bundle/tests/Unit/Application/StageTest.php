<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Application;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Event\RunningOrderPublished;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ContestRefused::class)]
#[CoversClass(RunningOrderPublished::class)]
#[CoversClass(Show::class)]
#[CoversClass(Stage::class)]
#[CoversClass(Timetable::class)]
final class StageTest extends TestCase
{
    public function testTheSameSeedDrawsTheSameOrder(): void
    {
        $site = $this->site();
        $site->stage->draw('gala', 'seed', 120);

        $drawn = $this->order($site);
        self::assertCount(4, $drawn);
        self::assertSame(['seed', 120], [$site->show()->seed, $site->show()->order?->breakSeconds]);

        $site->stage->move('gala', $drawn[0], 4);
        self::assertSame([$drawn[1], $drawn[2], $drawn[3], $drawn[0]], $this->order($site));
        $site->stage->publish('gala', true);
        $site->stage->draw('gala', 'seed', 0);
        self::assertSame([$drawn, false], [$this->order($site), $site->show()->orderPublished]);
    }

    public function testAnOrderIsPublishedOnceAndHidden(): void
    {
        $site = $this->site();

        foreach ([static fn () => $site->stage->publish('gala', true), static fn () => $site->stage->move('gala', 'e-1', 1), static fn () => $site->stage->scratch('gala', 'e-1')] as $change) {
            $this->assertReason('no_order', $change);
        }

        $site->stage->draw('gala', 'seed', 0);
        $site->listener->names();
        $site->stage->publish('gala', true);

        $event = $site->listener->told[0];
        self::assertInstanceOf(RunningOrderPublished::class, $event);
        self::assertSame($this->order($site), $event->order->ids());
        $site->stage->publish('gala', true);
        $site->stage->move('gala', $this->order($site)[0], 2);
        $site->stage->scratch('gala', 'e-1');
        self::assertSame([['RunningOrderPublished'], true], [$site->listener->names(), $site->show()->orderPublished]);

        $site->stage->publish('gala', false);
        self::assertSame([[], false], [$site->listener->names(), $site->show()->orderPublished]);
        $site->stage->publish('gala', true);
        self::assertSame(['RunningOrderPublished'], $site->listener->names());
    }

    public function testAPositionOutOfTheDivisionIsRefused(): void
    {
        $site = $this->site();
        $site->stage->draw('gala', 'seed', 0);

        $drawn = $this->order($site);

        foreach ([['e-1', 0], ['e-1', 5_001], ['ghost', 1]] as [$entry, $position]) {
            try {
                $site->stage->move('gala', $entry, $position);
                self::fail('The position is refused.');
            } catch (CosplayContestExceptionInterface) {
                self::assertSame($drawn, $this->order($site));
            }
        }
    }

    public function testWhoLeavesLeavesTheOrderAndWhoIsPromotedWaitsOffStage(): void
    {
        $site = $this->site();
        self::assertCount(4, $site->show()->offStage());
        $site->stage->draw('gala', 'seed', 60);
        $site->enter('e-5', 'eve');
        self::assertSame(['e-5'], array_map(static fn (Entry $entry): string => $entry->id, $site->show()->offStage()));
        $site->registry->withdraw('gala', 'e-1');
        self::assertSame([3, 60, false], [\count($this->order($site)), $site->show()->order?->breakSeconds, \in_array('e-1', $this->order($site), true)]);

        foreach (['e-2', 'e-3', 'e-4', 'e-5'] as $entry) {
            $site->registry->withdraw('gala', $entry);
        }

        self::assertSame([], $this->order($site));
    }

    public function testAWindowHasTwoEndsInOrder(): void
    {
        $early = new DateTimeImmutable('2026-06-01 UTC');
        $late = new DateTimeImmutable('2026-06-02 UTC');
        self::assertTrue(Timetable::isWindow(null, null));
        self::assertTrue(Timetable::isWindow($early, $late));
        self::assertFalse(Timetable::isWindow($early, $early));

        foreach ([[$early, null], [null, $late], [$late, $early]] as [$opens, $closes]) {
            foreach ([[$opens, $closes, null, null], [null, null, $opens, $closes]] as $windows) {
                try {
                    new Timetable(null, ...$windows);
                    self::fail('The window is refused.');
                } catch (InvalidCosplayContest $invalid) {
                    self::assertStringContainsString('opening', $invalid->getMessage());
                }
            }
        }
    }

    public function testAWindowHoldsItsOpeningAndNotItsClosing(): void
    {
        $opens = new DateTimeImmutable('2026-06-01 10:00 UTC');
        $closes = new DateTimeImmutable('2026-06-01 12:00 UTC');
        $before = $opens->modify('-1 second');
        $judging = new Timetable(null, $opens, $closes);
        $voting = new Timetable(null, null, null, $opens, $closes);

        self::assertSame([false, true, false], array_map($judging->isJudging(...), [$before, $opens, $closes]));
        self::assertSame([false, true, false], array_map($voting->isVoting(...), [$before, $opens, $closes]));
        self::assertSame([false, false, true], array_map($judging->isOver(...), [$before, $opens, $closes]));
        self::assertSame([false, false, true], array_map($voting->isOver(...), [$before, $opens, $closes]));
        self::assertFalse($judging->isVoting($opens));
        self::assertFalse($voting->isJudging($opens));
        self::assertTrue(new Timetable()->isOver($before));
    }

    public function testTheTimeOnStageCrossesAChangeOfTime(): void
    {
        self::assertNull(new Timetable()->at(0));
        $show = new Timetable(new DateTimeImmutable('2026-11-01 01:30', new DateTimeZone('America/Toronto')));

        self::assertSame(['2026-11-01T01:30:00-04:00', '2026-11-01T01:30:00-05:00'], [$show->at(0)?->format('c'), $show->at(3_600)?->format('c')]);
    }

    private function site(): Site
    {
        $site = new Site(Database::sqlite());
        $site->open();

        foreach (['ada', 'bob', 'cleo', 'dan'] as $index => $member) {
            $site->enter('e-'.($index + 1), $member);
        }

        return $site;
    }

    /**
     * @return list<string>
     */
    private function order(Site $site): array
    {
        return $site->show()->order?->ids() ?? [];
    }

    /**
     * @param Closure(): mixed $change
     */
    private function assertReason(string $reason, Closure $change): void
    {
        try {
            $change();
        } catch (ContestRefused $contestRefused) {
            self::assertSame($reason, $contestRefused->reason);

            return;
        }

        self::fail('The change is refused.');
    }
}

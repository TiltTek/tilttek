<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Slot;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;
use Tilttek\CosplayContest\Text;

#[CoversClass(RunningOrder::class)]
#[CoversClass(Slot::class)]
#[CoversClass(Text::class)]
final class RunningOrderTest extends TestCase
{
    public function testTheOrderIsDrawnFromTheSeedDivisionByDivision(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027');

        self::assertSame(['b2', 'b1', 'm2', 'm1', 'g1'], $order->ids());
        self::assertSame(['b2', 'b1', 'm2', 'm1', 'g1'], RunningOrder::draw(Masquerade::registrations(), 'spring-2027')->ids());
        self::assertSame(['b1', 'b2', 'm2', 'm1', 'g1'], RunningOrder::draw(Masquerade::registrations(), 'other')->ids());
        self::assertSame(0, $order->breakSeconds);
        self::assertSame('spring', $order->contest->id);
    }

    public function testTheOrderWithinADivisionIsTheOrderOfTheHashesOfTheSeedAndTheEntry(): void
    {
        $registrations = Registrations::of(Masquerade::contest());

        foreach (['b1', 'b2', 'b3', 'b4', 'b5'] as $index => $id) {
            $registrations = $registrations->register(Masquerade::entry($id, 'group', 'u'.$index), Masquerade::open());
        }

        self::assertSame(['b5', 'b1', 'b4', 'b3', 'b2'], RunningOrder::draw($registrations, 's1')->ids());
        self::assertSame(['b3', 'b2', 'b5', 'b1', 'b4'], RunningOrder::draw($registrations, 's5')->ids());
    }

    public function testTheSlotsCountTheChangeoverAndTheBreakBetweenDivisions(): void
    {
        $slots = RunningOrder::draw(Masquerade::registrations(), 'spring-2027')->slots();

        self::assertSame([[1, 'b2', 0, 90], [2, 'b1', 120, 60], [3, 'm2', 210, 120], [4, 'm1', 360, 180], [5, 'g1', 570, 150]], $this->table($slots));
        self::assertSame(720, $slots[4]->endsAt());

        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027', breakSeconds: 300);

        self::assertSame([[1, 'b2', 0, 90], [2, 'b1', 120, 60], [3, 'm2', 510, 120], [4, 'm1', 660, 180], [5, 'g1', 1_170, 150]], $this->table($order->slots()));
        self::assertSame(1_320, $order->seconds());
        self::assertSame(300, $order->breakSeconds);
        self::assertSame(660, $order->slotOf('m1')->startsAt);
        self::assertSame(4, $order->slotOf('m1')->position);
    }

    public function testAnEmptyOrderLastsNoSecond(): void
    {
        $order = RunningOrder::draw(Registrations::of(Masquerade::contest()), 'seed');

        self::assertSame([], $order->slots());
        self::assertSame(0, $order->seconds());
    }

    public function testDivisionsMayBeOrderedOrLeftOut(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027', ['group', 'master']);

        self::assertSame(['g1', 'm2', 'm1'], $order->ids());
    }

    public function testADivisionNamedTwiceIsRefused(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('The running order of contest "spring" names the division "master" twice.');

        RunningOrder::draw(Masquerade::registrations(), 'seed', ['master', 'group', 'master']);
    }

    public function testAnUnknownDivisionIsRefused(): void
    {
        $this->expectException(UnknownEntry::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" holds no division "elders".');

        RunningOrder::draw(Masquerade::registrations(), 'seed', ['elders']);
    }

    public function testOnlyRegisteredEntriesGoOnStage(): void
    {
        $registrations = Masquerade::registrations()->register(Masquerade::entry('b3', 'beginner', 'u20'), Masquerade::open());

        self::assertNotContains('b3', RunningOrder::draw($registrations, 'seed')->ids());
    }

    public function testTheSeedAndTheBreakAreBounded(): void
    {
        self::assertSame(3_600, RunningOrder::draw(Masquerade::registrations(), str_repeat('s', 200), breakSeconds: 3_600)->breakSeconds);

        foreach ([['', 0, 'The seed of a running order is one line of 1 to 200 characters, not blank.'], [str_repeat('s', 201), 0, 'The seed of a running order'], ['s', -1, 'The break between two divisions of contest "spring" is 0 to 3600 seconds.'], ['s', 3_601, 'The break between two divisions']] as [$seed, $break, $message]) {
            try {
                RunningOrder::draw(Masquerade::registrations(), $seed, breakSeconds: $break);
                self::fail('An order out of its bounds was drawn.');
            } catch (InvalidCosplayContest $invalidCosplayContest) {
                self::assertStringStartsWith($message, $invalidCosplayContest->getMessage());
            }
        }
    }

    public function testAnEntryMovesWithinItsDivision(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027');

        self::assertSame(['b1', 'b2', 'm2', 'm1', 'g1'], $order->moveTo('b1', 1)->ids());
        self::assertSame(['b2', 'b1', 'm1', 'm2', 'g1'], $order->moveTo('m2', 4)->ids());
        self::assertSame(['b2', 'b1', 'm1', 'm2', 'g1'], $order->moveTo('m1', 3)->ids());
        self::assertSame(['b2', 'b1', 'm2', 'm1', 'g1'], $order->moveTo('g1', 5)->ids());
        self::assertSame(300, RunningOrder::draw(Masquerade::registrations(), 'spring-2027', breakSeconds: 300)->moveTo('b1', 1)->breakSeconds);
        self::assertSame(['b2', 'b1', 'm2', 'm1', 'g1'], $order->ids());
    }

    public function testAnEntryMovedOutOfItsDivisionIsRefused(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027');

        foreach ([['m2', 2], ['m2', 5], ['b2', 3], ['g1', 4], ['g1', 6], ['b1', 0]] as [$id, $position]) {
            try {
                $order->moveTo($id, $position);
                self::fail(\sprintf('Entry "%s" moved to position %d.', $id, $position));
            } catch (InvalidCosplayContest $invalidCosplayContest) {
                self::assertStringContainsString(\sprintf('Entry "%s" moves within its division', $id), $invalidCosplayContest->getMessage());
            }
        }

        $this->expectExceptionMessageIsOrContains('Entry "m2" moves within its division "master", from position 3 to 4.');

        $order->moveTo('m2', 1);
    }

    public function testAScratchedEntryLeavesTheOrderAndTheOthersMoveUp(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027', breakSeconds: 60)->scratch('b1');

        self::assertSame([[1, 'b2', 0, 90], [2, 'm2', 180, 120], [3, 'm1', 330, 180], [4, 'g1', 600, 150]], $this->table($order->slots()));
        self::assertSame(60, $order->breakSeconds);
        self::assertSame(['b2', 'm1', 'g1'], $order->scratch('m2')->ids());
    }

    public function testAnUnknownEntryIsNamed(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027');

        foreach ([static fn (): Slot => $order->slotOf('x'), static fn (): RunningOrder => $order->moveTo('x', 1), static fn (): RunningOrder => $order->scratch('x')] as $call) {
            try {
                $call();
                self::fail('An unknown entry was found.');
            } catch (UnknownEntry $unknownEntry) {
                self::assertSame('Contest "spring" holds no entry "x".', $unknownEntry->getMessage());
            }
        }
    }

    public function testAnOrderIsRestoredAsStored(): void
    {
        $order = RunningOrder::of(Masquerade::registrations(), ['m1', 'm2', 'g1', 'b1'], 120);

        self::assertSame(['m1', 'm2', 'g1', 'b1'], $order->ids());
        self::assertSame(120, $order->breakSeconds);
        self::assertSame(0, RunningOrder::of(Masquerade::registrations(), [])->breakSeconds);
    }

    public function testARestoredOrderIsChecked(): void
    {
        $registrations = Masquerade::registrations()->register(Masquerade::entry('b3', 'beginner', 'u20'), Masquerade::open());
        $cases = [
            [['b1', 'x'], 'Contest "spring" has no registered entry "x" to put on stage.'],
            [['b3'], 'Contest "spring" has no registered entry "b3" to put on stage.'],
            [['b1', 'b2', 'b1'], 'The running order of contest "spring" names the entry "b1" twice.'],
            [['b1', 'm1', 'b2'], 'The running order of contest "spring" splits the division "beginner".'],
            [['m1', 'g1', 'b1', 'm2'], 'The running order of contest "spring" splits the division "master".'],
        ];

        foreach ($cases as [$ids, $message]) {
            try {
                RunningOrder::of($registrations, $ids);
                self::fail('A wrong order was restored.');
            } catch (InvalidCosplayContest $invalidCosplayContest) {
                self::assertSame($message, $invalidCosplayContest->getMessage());
            }
        }

        $this->expectExceptionMessageIsOrContains('The break between two divisions of contest "spring" is 0 to 3600 seconds.');

        RunningOrder::of($registrations, ['b1'], -1);
    }

    /**
     * @param list<Slot> $slots
     *
     * @return list<array{int, string, int, int}>
     */
    private function table(array $slots): array
    {
        return array_map(static fn (Slot $slot): array => [$slot->position, $slot->entry->id, $slot->startsAt, $slot->seconds], $slots);
    }
}

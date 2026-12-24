<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Store;

use Closure;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\ProgressionObserver;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Streak\StreakState;

/**
 * The contract every streak store passes: extend it with the store to test.
 */
abstract class StreakStoreTestCase extends TestCase
{
    abstract protected function store(): StreakStore;

    public function testAGestureIsKeptOnce(): void
    {
        $store = $this->store();

        self::assertTrue($store->add(self::gesture('daily', 'member:1', 'k1', 12, '2026-11-01 10:00')));
        self::assertFalse($store->add(self::gesture('daily', 'member:1', 'k1', 13, '2026-11-01 10:00')));
        self::assertTrue($store->add(self::gesture('weekly', 'member:1', 'k1', 2, '2026-11-01 10:00')));
        self::assertTrue($store->add(self::gesture('daily', 'member:1', 'k2', 10, '2026-11-01 11:00')));
        self::assertTrue($store->add(self::gesture('daily', 'member:1', 'k3', 12, '2026-11-01 12:00')));
        self::assertTrue($store->add(self::gesture('daily', 'member:2', 'k4', 11, '2026-11-01 12:00')));

        self::assertSame([10, 12], $store->units('daily', self::ref('member:1')));
        self::assertSame([2], $store->units('weekly', self::ref('member:1')));
        self::assertSame([], $store->units('daily', self::ref('member:3')));
    }

    public function testACancellationRemovesTheGesturesOfItsActivity(): void
    {
        $store = $this->store();
        $store->add(self::gesture('daily', 'member:1', 'k1', 12, '2026-11-01 10:00'));
        $store->add(self::gesture('weekly', 'member:1', 'k1', 2, '2026-11-01 10:00'));
        $store->add(self::gesture('daily', 'member:1', 'k2', 13, '2026-11-02 10:00'));

        $removed = $store->remove('k1');
        self::assertSame([0, 1], array_keys($removed));
        usort($removed, static fn (StreakGesture $a, StreakGesture $b): int => $a->streak <=> $b->streak);

        self::assertEquals([self::gesture('daily', 'member:1', 'k1', 12, '2026-11-01 10:00'), self::gesture('weekly', 'member:1', 'k1', 2, '2026-11-01 10:00')], $removed);
        self::assertSame([], $store->remove('k1'));
        self::assertSame([13], $store->units('daily', self::ref('member:1')));
    }

    public function testFrozenUnits(): void
    {
        $store = $this->store();

        self::assertTrue($store->freeze('daily', self::ref('member:1'), 14));
        self::assertFalse($store->freeze('daily', self::ref('member:1'), 14));
        self::assertTrue($store->freeze('daily', self::ref('member:1'), 12));
        self::assertTrue($store->freeze('weekly', self::ref('member:1'), 1));
        self::assertTrue($store->freeze('daily', self::ref('member:2'), 13));
        self::assertSame([12, 14], $store->frozen('daily', self::ref('member:1')));
        self::assertTrue($store->thaw('daily', self::ref('member:1'), 14));
        self::assertFalse($store->thaw('daily', self::ref('member:1'), 14));
        self::assertSame([12], $store->frozen('daily', self::ref('member:1')));
        self::assertSame([1], $store->frozen('weekly', self::ref('member:1')));
    }

    public function testPausedUnits(): void
    {
        $store = $this->store();

        self::assertTrue($store->pause('daily', self::ref('member:1'), 14));
        self::assertFalse($store->pause('daily', self::ref('member:1'), 14));
        self::assertTrue($store->pause('daily', self::ref('member:1'), 12));
        self::assertTrue($store->pause('weekly', self::ref('member:1'), 1));
        self::assertTrue($store->pause('daily', self::ref('member:2'), 13));
        self::assertSame([12, 14], $store->paused('daily', self::ref('member:1')));
        self::assertSame([], $store->frozen('daily', self::ref('member:1')));
        self::assertTrue($store->unpause('daily', self::ref('member:1'), 14));
        self::assertFalse($store->unpause('daily', self::ref('member:1'), 14));
        self::assertSame([12], $store->paused('daily', self::ref('member:1')));
        self::assertSame([1], $store->paused('weekly', self::ref('member:1')));
        self::assertSame([13], $store->paused('daily', self::ref('member:2')));
    }

    public function testExcuses(): void
    {
        $store = $this->store();
        $outage = new Excuse('outage', new DateTimeImmutable('2026-12-12 22:00 UTC'), new DateTimeImmutable('2026-12-13 03:00 UTC'), ['daily', 'weekly']);
        $closure = new Excuse('closure', new DateTimeImmutable('2026-12-24 00:00 UTC'), new DateTimeImmutable('2026-12-27 00:00 UTC'));
        $same = new Excuse('another', new DateTimeImmutable('2026-12-24 00:00 UTC'), new DateTimeImmutable('2026-12-25 00:00 UTC'), [], [self::ref('member:2'), self::ref('member:1')]);

        self::assertSame([], $store->excuses());
        // Given out of order, so that only the order by start, then key, lists them right.
        self::assertTrue($store->excuse($same));
        self::assertTrue($store->excuse($closure));
        self::assertTrue($store->excuse($outage));
        self::assertFalse($store->excuse(new Excuse('outage', new DateTimeImmutable('2026-01-01 UTC'), new DateTimeImmutable('2026-01-02 UTC'))));
        self::assertEquals([$outage, $same, $closure], $store->excuses());
        self::assertTrue($store->lift('outage'));
        self::assertFalse($store->lift('outage'));
        self::assertEquals([$same, $closure], $store->excuses());
    }

    public function testSharedStreaks(): void
    {
        $store = $this->store();
        $pair = new SharedStreak('s1', 'daily', self::ref('member:1'), self::ref('member:2'), new DateTimeImmutable('2026-11-02 10:00 UTC'));
        $other = new SharedStreak('s0', 'weekly', self::ref('member:3'), self::ref('member:1'), new DateTimeImmutable('2026-11-02 11:00 UTC'));

        self::assertNull($store->shared('s1'));
        self::assertTrue($store->share($pair));
        self::assertFalse($store->share(new SharedStreak('s1', 'weekly', self::ref('member:4'), self::ref('member:5'), new DateTimeImmutable('2026-11-02 10:00 UTC'))));
        self::assertTrue($store->share($other));
        self::assertEquals($pair, $store->shared('s1'));
        self::assertEquals([$other, $pair], $store->sharedWith(self::ref('member:1')));
        self::assertEquals([$pair], $store->sharedWith(self::ref('member:2')));
        self::assertSame([], $store->sharedWith(self::ref('member:4')));

        self::assertTrue($store->acceptShared('s1', new DateTimeImmutable('2026-11-03 09:00 UTC')));
        self::assertFalse($store->acceptShared('s1', new DateTimeImmutable('2026-11-04 09:00 UTC')));
        self::assertFalse($store->acceptShared('s9', new DateTimeImmutable('2026-11-04 09:00 UTC')));
        self::assertEquals($pair->accepted(new DateTimeImmutable('2026-11-03 09:00 UTC')), $store->shared('s1'));
        self::assertNull($store->shared('s0')?->acceptedAt);

        self::assertTrue($store->unshare('s1'));
        self::assertFalse($store->unshare('s1'));
        self::assertNull($store->shared('s1'));
        self::assertEquals([$other], $store->sharedWith(self::ref('member:1')));
    }

    public function testTheRunASharedStreakWasSeenOn(): void
    {
        $store = $this->store();
        $store->share(new SharedStreak('s2', 'daily', self::ref('member:1'), self::ref('member:2'), new DateTimeImmutable('2026-11-02 10:00 UTC'), new DateTimeImmutable('2026-11-02 11:00 UTC')));
        $store->share(new SharedStreak('s1', 'daily', self::ref('member:3'), self::ref('member:4'), new DateTimeImmutable('2026-11-02 10:00 UTC'), new DateTimeImmutable('2026-11-02 11:00 UTC')));
        $store->share(new SharedStreak('s3', 'weekly', self::ref('member:1'), self::ref('member:3'), new DateTimeImmutable('2026-11-02 10:00 UTC'), new DateTimeImmutable('2026-11-02 11:00 UTC')));
        $store->share(new SharedStreak('s4', 'daily', self::ref('member:5'), self::ref('member:6'), new DateTimeImmutable('2026-11-02 10:00 UTC')));

        self::assertSame([], $store->aliveShared('daily'));
        $store->seeShared('s2', 3, 20762);
        $store->seeShared('s1', 1, 20761);
        $store->seeShared('s3', 2, 2966);
        $store->seeShared('s9', 1, 20761);
        self::assertNull($store->shared('s9'));
        self::assertSame([[3, 20762], [0, null]], array_map(static fn (?SharedStreak $shared): array => [$shared?->current, $shared?->lastActive], [$store->shared('s2'), $store->shared('s4')]));
        self::assertSame(['s1', 's2'], array_map(static fn (SharedStreak $shared): string => $shared->key, $store->aliveShared('daily')));
        self::assertEquals([$store->shared('s3')], $store->aliveShared('weekly'));

        // Broken, a run is no longer alive; accepted later, a shared streak keeps the run it was seen on.
        $store->seeShared('s1', 0, null);
        $store->seeShared('s4', 1, 20763);
        self::assertTrue($store->acceptShared('s4', new DateTimeImmutable('2026-11-03 09:00 UTC')));
        self::assertSame(['s2', 's4'], array_map(static fn (SharedStreak $shared): string => $shared->key, $store->aliveShared('daily')));
        self::assertSame([1, 20763], [$store->shared('s4')?->current, $store->shared('s4')?->lastActive]);
        self::assertSame([1, 20763], [$store->sharedWith(self::ref('member:6'))[0]->current, $store->sharedWith(self::ref('member:6'))[0]->lastActive]);
    }

    public function testReminders(): void
    {
        $store = $this->store();
        $first = new Reminder('daily', self::ref('member:2'), 1200);
        $second = new Reminder('daily', self::ref('member:1'), 480, 20759);

        self::assertNull($store->reminder('daily', self::ref('member:1')));
        $store->remind($first);
        $store->remind($second);
        $store->remind(new Reminder('weekly', self::ref('member:1'), 600));
        self::assertEquals($second, $store->reminder('daily', self::ref('member:1')));
        self::assertEquals([$second, $first], $store->reminders('daily'));

        $store->remind($second->toldFor(20760));
        self::assertEquals(new Reminder('daily', self::ref('member:1'), 480, 20760), $store->reminder('daily', self::ref('member:1')));
        self::assertCount(2, $store->reminders('daily'));
        self::assertTrue($store->stopReminding('daily', self::ref('member:1')));
        self::assertFalse($store->stopReminding('daily', self::ref('member:1')));
        self::assertEquals([$first], $store->reminders('daily'));
        self::assertNotNull($store->reminder('weekly', self::ref('member:1')));
    }

    public function testAReminderIsMarkedAsTold(): void
    {
        $store = $this->store();
        $read = new Reminder('daily', self::ref('member:1'), 480, 20759);
        $others = [new Reminder('daily', self::ref('member:2'), 480), new Reminder('weekly', self::ref('member:1'), 480)];

        foreach ([$read, ...$others] as $reminder) {
            $store->remind($reminder);
        }

        $store->markReminded($read, 20760);

        self::assertEquals(new Reminder('daily', self::ref('member:1'), 480, 20760), $store->reminder('daily', self::ref('member:1')));
        self::assertEquals($others, [$store->reminder('daily', self::ref('member:2')), $store->reminder('weekly', self::ref('member:1'))]);
    }

    public function testAReminderChangedSinceItWasReadIsNotMarked(): void
    {
        $store = $this->store();
        $read = new Reminder('daily', self::ref('member:1'), 480, 20759);
        $changed = new Reminder('daily', self::ref('member:1'), 1200, 20759);
        $store->remind($changed);

        $store->markReminded($read, 20760);

        self::assertEquals($changed, $store->reminder('daily', self::ref('member:1')));
    }

    public function testAReminderStoppedOrErasedSinceItWasReadDoesNotComeBack(): void
    {
        $store = $this->store();
        $stopped = new Reminder('daily', self::ref('member:1'), 480);
        $erased = new Reminder('daily', self::ref('member:2'), 480);
        $store->remind($stopped);
        $store->remind($erased);
        $store->stopReminding('daily', self::ref('member:1'));
        $store->eraseMember(self::ref('member:2'));

        $store->markReminded($stopped, 20760);
        $store->markReminded($erased, 20760);

        self::assertSame([], $store->reminders('daily'));
    }

    /**
     * @return iterable<string, array{Closure(StreakStore): mixed, list<string>, list<array{string, int, ?int}>}>
     */
    public static function whatHappensDuringTheFirstNotice(): iterable
    {
        $first = self::ref('member:1');
        $second = self::ref('member:2');

        yield 'nothing' => [static fn (): null => null, ['member:1', 'member:2', 'member:3'], [['member:1', 1200, 20760], ['member:2', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'the member told stops' => [static fn (StreakStore $store): bool => $store->stopReminding('daily', $first), ['member:1', 'member:2', 'member:3'], [['member:2', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'the member told changes the time' => [static fn (StreakStore $store) => $store->remind(new Reminder('daily', $first, 1230)), ['member:1', 'member:2', 'member:3'], [['member:1', 1230, null], ['member:2', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'the member told is erased' => [static fn (StreakStore $store): int => $store->eraseMember($first), ['member:1', 'member:2', 'member:3'], [['member:2', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'the next member stops' => [static fn (StreakStore $store): bool => $store->stopReminding('daily', $second), ['member:1', 'member:3'], [['member:1', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'the next member changes the time' => [static fn (StreakStore $store) => $store->remind(new Reminder('daily', $second, 1320)), ['member:1', 'member:3'], [['member:1', 1200, 20760], ['member:2', 1320, null], ['member:3', 1200, 20760]]];
        yield 'the next member is erased' => [static fn (StreakStore $store): int => $store->eraseMember($second), ['member:1', 'member:3'], [['member:1', 1200, 20760], ['member:3', 1200, 20760]]];
        yield 'another round tells the next member' => [static fn (StreakStore $store) => $store->remind(new Reminder('daily', $second, 1200, 20760)), ['member:1', 'member:3'], [['member:1', 1200, 20760], ['member:2', 1200, 20760], ['member:3', 1200, 20760]]];
    }

    /**
     * @param Closure(StreakStore): mixed    $meanwhile
     * @param list<string>                   $expectedTold
     * @param list<array{string, int, ?int}> $expectedKept
     */
    #[DataProvider('whatHappensDuringTheFirstNotice')]
    public function testARoundOfRemindersFollowsWhatTheMembersChangeMeanwhile(Closure $meanwhile, array $expectedTold, array $expectedKept): void
    {
        $store = $this->store();

        foreach (['member:1', 'member:2', 'member:3'] as $member) {
            $store->add(self::gesture('daily', $member, 'game:'.$member, 20759, '2026-11-02 10:00'));
            $store->remind(new Reminder('daily', self::ref($member), 1200));
        }

        $told = [];
        $observer = self::createStub(ProgressionObserver::class);
        $observer->method('streakInDanger')->willReturnCallback(static function (StreakInDanger $danger) use (&$told, $store, $meanwhile): void {
            if ([] === $told) {
                $meanwhile($store);
            }

            $told[] = $danger->member->toString();
        });
        $rules = StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]], 'UTC');

        $count = new StreakKeeper($rules, $store, $observer)->remind(new DateTimeImmutable('2026-11-03 21:00 UTC'));

        self::assertSame($expectedTold, $told);
        self::assertSame(\count($expectedTold), $count);
        self::assertSame($expectedKept, array_map(static fn (Reminder $reminder): array => [$reminder->member->toString(), $reminder->minutes, $reminder->lastUnit], $store->reminders('daily')));
    }

    public function testStates(): void
    {
        $store = $this->store();
        $alive = new StreakState('daily', self::ref('member:1'), 3, 5, 10, 12, 'America/Toronto', 240);
        $broken = new StreakState('daily', self::ref('member:2'), 0, 4, null, 8, 'UTC');
        $recent = new StreakState('daily', self::ref('member:3'), 1, 1, 20, 20, 'UTC');
        $other = new StreakState('weekly', self::ref('member:1'), 2, 2, 1, 2, 'UTC');

        self::assertNull($store->state('daily', self::ref('member:1')));

        foreach ([$alive, $broken, $recent, $other] as $state) {
            $store->save($state);
        }

        self::assertEquals($alive, $store->state('daily', self::ref('member:1')));
        self::assertEquals($broken, $store->state('daily', self::ref('member:2')));
        self::assertEquals([$alive], $store->alive('daily', 13));
        self::assertSame([], $store->alive('daily', 12));
        self::assertEquals([$alive, $recent], $this->sorted($store->alive('daily', 21)));

        $moved = new StreakState('daily', self::ref('member:1'), 0, 5, null, 12, 'Europe/Paris');
        $store->save($moved);
        self::assertEquals($moved, $store->state('daily', self::ref('member:1')));
        $store->discard('daily', self::ref('member:1'));
        self::assertNull($store->state('daily', self::ref('member:1')));
        self::assertEquals($other, $store->state('weekly', self::ref('member:1')));
    }

    public function testARebuildForgetsTheGesturesOfAPeriod(): void
    {
        $store = $this->store();
        $store->add(self::gesture('daily', 'member:1', 'k1', 10, '2026-10-01 10:00'));
        $store->add(self::gesture('daily', 'member:1', 'k2', 11, '2026-11-01 10:00'));
        $store->add(self::gesture('daily', 'member:1', 'k3', 12, '2026-11-02 10:00'));
        $store->freeze('daily', self::ref('member:1'), 13);

        self::assertSame(2, $store->forget(new DateTimeImmutable('2026-11-01 10:00 UTC')));
        self::assertSame([10], $store->units('daily', self::ref('member:1')));
        self::assertSame(1, $store->forget(null));
        self::assertSame([], $store->units('daily', self::ref('member:1')));
        self::assertSame([13], $store->frozen('daily', self::ref('member:1')));
    }

    public function testAMemberIsErased(): void
    {
        $store = $this->store();
        $store->add(self::gesture('daily', 'member:1', 'k1', 10, '2026-10-01 10:00'));
        $store->add(self::gesture('weekly', 'member:1', 'k1', 1, '2026-10-01 10:00'));
        $store->add(self::gesture('daily', 'member:2', 'k2', 10, '2026-10-01 10:00'));
        $store->freeze('daily', self::ref('member:1'), 11);
        $store->freeze('daily', self::ref('member:2'), 11);
        $store->save(new StreakState('daily', self::ref('member:1'), 1, 1, 10, 10, 'UTC'));
        $store->save(new StreakState('daily', self::ref('member:2'), 1, 1, 10, 10, 'UTC'));
        $store->pause('daily', self::ref('member:1'), 12);
        $store->pause('daily', self::ref('member:2'), 12);
        $store->remind(new Reminder('daily', self::ref('member:1'), 600));
        $store->remind(new Reminder('daily', self::ref('member:2'), 600));
        $store->share(new SharedStreak('s1', 'daily', self::ref('member:2'), self::ref('member:1'), new DateTimeImmutable('2026-10-01 10:00 UTC')));
        $store->share(new SharedStreak('s2', 'daily', self::ref('member:2'), self::ref('member:3'), new DateTimeImmutable('2026-10-01 10:00 UTC')));
        $store->excuse(new Excuse('outage', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC')));
        $store->excuse(new Excuse('pair', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC'), ['daily'], [self::ref('member:1'), self::ref('member:2')]));
        $store->excuse(new Excuse('alone', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC'), [], [self::ref('member:1')]));
        $store->excuse(new Excuse('other', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC'), [], [self::ref('member:2')]));

        self::assertSame(9, $store->eraseMember(self::ref('member:1')));
        self::assertSame([], $store->units('daily', self::ref('member:1')));
        self::assertSame([], $store->frozen('daily', self::ref('member:1')));
        self::assertSame([], $store->paused('daily', self::ref('member:1')));
        self::assertNull($store->state('daily', self::ref('member:1')));
        self::assertNull($store->reminder('daily', self::ref('member:1')));
        self::assertNull($store->shared('s1'));
        self::assertSame([10], $store->units('daily', self::ref('member:2')));
        self::assertSame([11], $store->frozen('daily', self::ref('member:2')));
        self::assertSame([12], $store->paused('daily', self::ref('member:2')));
        self::assertNotNull($store->state('daily', self::ref('member:2')));
        self::assertNotNull($store->reminder('daily', self::ref('member:2')));
        self::assertNotNull($store->shared('s2'));
        self::assertEquals([
            new Excuse('other', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC'), [], [self::ref('member:2')]),
            new Excuse('outage', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC')),
            new Excuse('pair', new DateTimeImmutable('2026-10-01 10:00 UTC'), new DateTimeImmutable('2026-10-01 12:00 UTC'), ['daily'], [self::ref('member:2')]),
        ], $store->excuses());
        self::assertSame(0, $store->eraseMember(self::ref('member:1')));
    }

    protected static function gesture(string $streak, string $member, string $activity, int $unit, string $at): StreakGesture
    {
        return new StreakGesture($streak, self::ref($member), $activity, $unit, new DateTimeImmutable($at.' UTC'));
    }

    protected static function ref(string $reference): ResourceReference
    {
        return ResourceReference::fromString($reference);
    }

    /**
     * @param list<StreakState> $states
     *
     * @return list<StreakState>
     */
    private function sorted(array $states): array
    {
        usort($states, static fn (StreakState $a, StreakState $b): int => $a->member->toString() <=> $b->member->toString());

        return $states;
    }
}

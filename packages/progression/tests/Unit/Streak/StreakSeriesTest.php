<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Streak;

use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Activity\Activity;
use Tilttek\Progression\Contract\SharedStreakLock;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Exception\StreakRefused;
use Tilttek\Progression\Exception\UnknownStreak;
use Tilttek\Progression\Lock\InMemorySharedStreakLock;
use Tilttek\Progression\Progression;
use Tilttek\Progression\Streak\ContextDayStart;
use Tilttek\Progression\Streak\ContextTimezone;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\SharedStreakBroken;
use Tilttek\Progression\Streak\SharedStreakStatus;
use Tilttek\Progression\Streak\StreakInDanger;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Streak\StreakStarted;
use Tilttek\Progression\Streak\StreakStatus;
use Tilttek\Progression\Tests\Unit\Fixture\Kit;
use Tilttek\Progression\Tracks;

/**
 * The streaks' days kept without a gesture — excused by the site, paused by the member, left out by a schedule —, the
 * catch-up of yesterday, the streaks two members share, and the reminder of a streak in danger.
 */
#[CoversClass(Progression::class)]
#[CoversClass(StreakKeeper::class)]
#[CoversClass(SharedStreakStatus::class)]
#[CoversClass(StreakInDanger::class)]
#[CoversClass(StreakStarted::class)]
#[CoversClass(SharedStreakBroken::class)]
#[CoversClass(SharedStreak::class)]
#[CoversClass(Excuse::class)]
#[CoversClass(StreakRefused::class)]
final class StreakSeriesTest extends TestCase
{
    public function testAnExcuseKeepsTheStreaksOverAnOutage(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('k2', 'member:1', 'game.played', '2026-11-03 10:00');
        $kit->record('k3', 'member:2', 'game.played', '2026-11-03 10:00');

        // The 4th, in UTC; another streak's excuse changes nothing.
        self::assertTrue($kit->progression->excuse(new Excuse('outage', $this->at('2026-11-04 08:00'), $this->at('2026-11-04 09:00'), ['daily'])));
        self::assertFalse($kit->progression->excuse(new Excuse('outage', $this->at('2026-11-04 08:00'), $this->at('2026-11-04 09:00'))));
        self::assertTrue($kit->progression->excuse(new Excuse('other', $this->at('2026-11-05 08:00'), $this->at('2026-11-05 09:00'), ['club'])));
        self::assertSame(['outage', 'other'], array_map(static fn (Excuse $excuse): string => $excuse->key, $kit->progression->excuses()));

        $kit->clock->set('2026-11-05 00:30 UTC');
        self::assertSame(0, $kit->progression->sweep());
        $kit->record('k4', 'member:1', 'game.played', '2026-11-05 10:00');
        self::assertSame([3, 1], [$kit->progression->streak($this->ref('member:1'), 'daily')->current, $kit->progression->streak($this->ref('member:1'), 'daily')->graceLeft]);
        $kit->clock->set('2026-11-06 00:30 UTC');
        self::assertSame(0, $kit->progression->sweep());
        self::assertSame([], $this->told($kit, 'broken'));

        // Lifted, the outage no longer keeps the 4th: the grace forgives it for member:1, and member:2, who missed the
        // 5th too, is found broken.
        self::assertTrue($kit->progression->lift('outage'));
        self::assertFalse($kit->progression->lift('outage'));
        self::assertSame([3, 0], [$kit->progression->streak($this->ref('member:1'), 'daily')->current, $kit->progression->streak($this->ref('member:1'), 'daily')->graceLeft]);
        self::assertSame(1, $kit->progression->sweep());
        self::assertSame(['broken daily member:2 1 20760 2026-11-06 00:30'], $this->told($kit, 'broken'));
    }

    public function testARebuildRespectsTheExcuses(): void
    {
        $kit = $this->kit();
        $kit->progression->excuse(new Excuse('outage', $this->at('2026-11-04 08:00'), $this->at('2026-11-04 09:00')));
        $kit->record('k1', 'member:1', 'game.played', '2026-11-03 10:00');
        $kit->record('k2', 'member:1', 'game.played', '2026-11-05 10:00');

        $kit->projector->rebuild($kit->projection);

        self::assertSame(2, $kit->progression->streak($this->ref('member:1'), 'daily')->current);
        self::assertSame([], $this->told($kit, 'broken'));
    }

    public function testAPauseKeepsTheRunWithoutAddingToIt(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('k2', 'member:1', 'game.played', '2026-11-03 10:00');

        self::assertSame(2, $kit->progression->pause($member, 'daily', $this->at('2026-11-04 00:00'), $this->at('2026-11-06 00:00')));
        self::assertSame([20761, 20762], $kit->streakStore->paused('daily', $member));
        // Paused again, the days already paused count once.
        self::assertSame(1, $kit->progression->pause($member, 'daily', $this->at('2026-11-05 00:00'), $this->at('2026-11-07 00:00')));
        $kit->clock->set('2026-11-07 12:00 UTC');
        self::assertSame(0, $kit->progression->sweep());
        $kit->record('k3', 'member:1', 'game.played', '2026-11-07 10:00');

        self::assertSame(3, $kit->progression->streak($member, 'daily')->current);
        self::assertSame([], $this->told($kit, 'broken'));
    }

    public function testAPauseIsRefused(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->clock->set('2026-11-03 12:00 UTC');

        foreach ([
            'The streak "weekly" cannot be paused.' => static fn (Progression $progression): int => $progression->pause($member, 'weekly', new DateTimeImmutable('2026-11-04 UTC'), new DateTimeImmutable('2026-11-05 UTC')),
            'A pause ends after it starts, and starts no earlier than today.' => static fn (Progression $progression): int => $progression->pause($member, 'daily', new DateTimeImmutable('2026-11-02 23:59:59 UTC'), new DateTimeImmutable('2026-11-04 UTC')),
            'The streak "daily" is paused at most 3 units in 2026.' => static fn (Progression $progression): int => $progression->pause($member, 'daily', new DateTimeImmutable('2026-12-28 UTC'), new DateTimeImmutable('2027-01-02 UTC')),
        ] as $message => $pause) {
            try {
                $pause($kit->progression);
                self::fail('The pause was not refused.');
            } catch (StreakRefused $refused) {
                self::assertSame($message, $refused->getMessage());
            }
        }

        foreach (['2026-11-04 00:00', '2026-11-03 23:00'] as $until) {
            try {
                $kit->progression->pause($member, 'daily', $this->at('2026-11-04 00:00'), $this->at($until));
                self::fail('The pause was not refused.');
            } catch (StreakRefused $refused) {
                self::assertSame('A pause ends after it starts, and starts no earlier than today.', $refused->getMessage());
            }
        }

        // Today is allowed; three days a year, each year its own.
        self::assertSame(1, $kit->progression->pause($member, 'daily', $this->at('2026-11-03 00:00'), $this->at('2026-11-04 00:00')));
        self::assertSame(4, $kit->progression->pause($member, 'daily', $this->at('2026-12-30 00:00'), $this->at('2027-01-03 00:00')));
        self::assertSame([], $kit->streakStore->paused('daily', $this->ref('member:2')));

        $this->expectExceptionObject(StreakRefused::because('The streak "daily" is paused at most 3 units in 2027.'));

        $kit->progression->pause($member, 'daily', $this->at('2027-02-01 00:00'), $this->at('2027-02-03 00:00'));
    }

    public function testAResumeLiftsThePauseFromToday(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->clock->set('2026-11-03 12:00 UTC');
        $kit->progression->pause($member, 'daily', $this->at('2026-11-03 00:00'), $this->at('2026-11-06 00:00'));
        $kit->clock->set('2026-11-04 12:00 UTC');

        self::assertSame(2, $kit->progression->resume($member, 'daily'));
        self::assertSame(0, $kit->progression->resume($member, 'daily'));
        self::assertSame([20760], $kit->streakStore->paused('daily', $member));
    }

    public function testYesterdaysGestureCountsUntilTheCatchUpRunsOut(): void
    {
        $kit = $this->kit();

        $this->late($kit, 'k1', '2026-11-02 10:00', '2026-11-02 10:00');
        $this->late($kit, 'k2', '2026-11-03 20:00', '2026-11-04 05:59');
        self::assertSame(2, $kit->progression->streak($this->ref('member:1'), 'daily')->current);
        self::assertSame([20759, 20760], $kit->streakStore->units('daily', $this->ref('member:1')));

        // Recorded past the catch-up, the gesture of the 5th counts for the 6th: the 5th is missed.
        $this->late($kit, 'k3', '2026-11-05 20:00', '2026-11-06 06:00');
        self::assertSame([20759, 20760, 20763], $kit->streakStore->units('daily', $this->ref('member:1')));
        self::assertSame(1, $kit->progression->streak($this->ref('member:1'), 'daily')->current);
    }

    public function testAScheduledStreakAsksOnlyForItsDays(): void
    {
        $kit = $this->kit();
        // A Tuesday starts no run: nothing to offer.
        $kit->record('t1', 'member:2', 'session.played', '2026-11-03 19:00');
        self::assertSame([], $this->told($kit, 'started club member:2'));

        foreach (['2026-11-02', '2026-11-04', '2026-11-06'] as $index => $day) {
            $kit->record('k'.$index, 'member:1', 'session.played', $day.' 19:00');
        }

        $kit->clock->set('2026-11-08 23:00 UTC');
        self::assertSame(0, $kit->progression->sweep());
        $kit->record('k9', 'member:1', 'session.played', '2026-11-09 19:00');

        self::assertSame(4, $kit->progression->streak($this->ref('member:1'), 'club')->current);
    }

    public function testTwoMembersShareAStreak(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->record('k0', 'member:1', 'game.played', '2026-11-01 10:00');
        $kit->clock->set('2026-11-02 08:00 UTC');

        $invited = $kit->progression->invite('s1', 'daily', $one, $two);
        self::assertEquals(new SharedStreak('s1', 'daily', $one, $two, $this->at('2026-11-02 08:00')), $invited);
        self::assertEquals(new StreakStatus('daily', graceLeft: 1), $this->shared($kit, 's1'));
        self::assertSame($invited->key, $kit->progression->sharedStreak('s1')?->shared->key);

        $kit->clock->set('2026-11-02 09:00 UTC');
        self::assertEquals($invited->accepted($this->at('2026-11-02 09:00')), $kit->progression->accept('s1', $two));

        // Both play on the 2nd and the 3rd; on the 4th only one does, forgiven by the grace; on the 5th both again.
        foreach (['2026-11-02', '2026-11-03', '2026-11-05'] as $day) {
            $kit->record('a'.$day, 'member:1', 'game.played', $day.' 10:00');
            $kit->record('b'.$day, 'member:2', 'game.played', $day.' 11:00');
        }

        $kit->record('a4', 'member:1', 'game.played', '2026-11-04 10:00');
        $kit->clock->set('2026-11-05 12:00 UTC');

        $status = $this->shared($kit, 's1');
        self::assertSame([3, 3, 20759, 20762, 0], [$status->current, $status->best, $status->start, $status->lastActive, $status->graceLeft]);

        // A frozen day of one member and a day the other played keep the run; nothing on the 7th breaks it.
        $kit->progression->freeze($two, 'daily', $this->at('2026-11-06 12:00'));
        $kit->record('a6', 'member:1', 'game.played', '2026-11-06 10:00');
        $kit->clock->set('2026-11-07 23:00 UTC');
        self::assertSame(3, $this->shared($kit, 's1')->current);
        $kit->clock->set('2026-11-08 01:00 UTC');
        self::assertSame(0, $this->shared($kit, 's1')->current);
        self::assertSame(3, $this->shared($kit, 's1')->best);
        self::assertSame(['s1'], array_map(static fn (SharedStreakStatus $status): string => $status->shared->key, $kit->progression->sharedStreaks($two)));
        self::assertNull($kit->progression->sharedStreak('none'));
    }

    public function testASharedStreakThatBreaksIsToldOnceTheSameToBoth(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'daily', $one, $two);
        $kit->progression->accept('s1', $two);

        // Each misses a day the other played, both forgiven by their own grace; together, two days are missed.
        foreach (['a2' => '2026-11-02', 'a3' => '2026-11-03', 'a5' => '2026-11-05'] as $key => $day) {
            $kit->record($key, 'member:1', 'game.played', $day.' 10:00');
        }

        foreach (['b2' => '2026-11-02', 'b4' => '2026-11-04'] as $key => $day) {
            $kit->record($key, 'member:2', 'game.played', $day.' 10:00');
        }

        self::assertSame([1, 20759], $this->sharedRun($kit, 's1'));
        self::assertSame([], $this->told($kit, 'shared-broken'));

        // The gesture of the 5th finds the shared run over, and begins the next one: the members' own runs go on.
        $kit->record('b5', 'member:2', 'game.played', '2026-11-05 11:00');
        self::assertSame(['shared-broken s1 daily 1 20759 2026-11-05 11:00'], $this->told($kit, 'shared-broken'));
        self::assertSame([1, 20762], $this->sharedRun($kit, 's1'));
        self::assertSame([3, 3], [$kit->progression->streak($one, 'daily')->current, $kit->progression->streak($two, 'daily')->current]);
        self::assertSame([], $this->told($kit, 'broken'));

        // Broken, it is told once: neither the sweep nor another gesture tells it again.
        $kit->clock->set('2026-11-06 12:00 UTC');
        self::assertSame(0, $kit->progression->sweep());
        $kit->record('a6', 'member:1', 'game.played', '2026-11-06 10:00');
        self::assertCount(1, $this->told($kit, 'shared-broken'));
    }

    public function testTheSweepFindsASharedStreakBrokenAndTellsItAgainWhenTheObserverFailed(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'daily', $one, $two);
        $kit->progression->accept('s1', $two);
        $kit->progression->invite('s2', 'weekly', $one, $two);
        $kit->progression->accept('s2', $two);
        $kit->record('a2', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('a3', 'member:1', 'game.played', '2026-11-03 10:00');
        $kit->record('b2', 'member:2', 'game.played', '2026-11-02 10:00');
        $kit->record('b4', 'member:2', 'game.played', '2026-11-04 10:00');
        $kit->clock->set('2026-11-05 00:30 UTC');
        $kit->recorder->failures = 1;

        try {
            $kit->progression->sweep();
            self::fail('The observer did not fail.');
        } catch (RuntimeException) {
        }

        // The members' runs are alive; the shared one, not yet told, is kept alive to be told again.
        self::assertTrue($kit->streakStore->shared('s1')?->isAlive());
        self::assertSame(1, $kit->progression->sweep());
        self::assertSame(['shared-broken s1 daily 1 20759 2026-11-05 00:30'], $this->told($kit, 'shared-broken'));
        self::assertSame(0, $kit->progression->sweep());
        // The weekly one goes on, untold.
        self::assertSame([1, 2966], $this->sharedRun($kit, 's2'));
    }

    public function testASharedStreakSeenBeforeItsAcceptanceOrOfAnotherStreakIsLeftAlone(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'daily', $one, $two);
        $kit->progression->invite('s2', 'weekly', $two, $one);
        $kit->progression->accept('s2', $one);
        $kit->record('a2', 'member:1', 'session.played', '2026-11-02 10:00');
        $kit->record('b2', 'member:2', 'session.played', '2026-11-02 10:00');
        $kit->record('a3', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('b3', 'member:2', 'game.played', '2026-11-02 10:00');

        // s1 waits for its acceptance; s2 moved with the game, not with the session.
        self::assertSame([0, null], $this->sharedRun($kit, 's1'));
        self::assertSame([1, 2966], $this->sharedRun($kit, 's2'));
    }

    public function testACancelledGestureTakesTheSharedRunBackSilently(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'daily', $one, $two);
        $kit->progression->accept('s1', $two);
        $kit->record('a2', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('b2', 'member:2', 'game.played', '2026-11-02 10:00');
        self::assertSame(1, $this->sharedRun($kit, 's1')[0]);

        $kit->clock->set('2026-11-02 12:00 UTC');
        $kit->journal->cancel('b2');

        self::assertSame([0, null], $this->sharedRun($kit, 's1'));
        self::assertSame([], $this->told($kit, 'shared-broken'));
    }

    public function testAKeeperWithoutObserverBreaksASharedStreakInSilence(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'daily', $one, $two);
        $kit->progression->accept('s1', $two);
        $kit->record('a2', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('b2', 'member:2', 'game.played', '2026-11-02 10:00');

        self::assertSame(3, new StreakKeeper($kit->streaks, $kit->streakStore)->sweep(new DateTimeImmutable('2026-11-06 00:00 UTC')));
        self::assertFalse($kit->streakStore->shared('s1')?->isAlive());
    }

    public function testAnExcuseKeepsOnlyTheStreaksOfTheMembersItNames(): void
    {
        $kit = $this->kit();
        [$one, $two, $three] = [$this->ref('member:1'), $this->ref('member:2'), $this->ref('member:3')];

        foreach (['member:1', 'member:2', 'member:3'] as $index => $member) {
            $kit->record('k'.$index, $member, 'game.played', '2026-11-02 10:00');
        }

        $kit->progression->excuse(new Excuse('league', $this->at('2026-10-01 00:00'), $this->at('2026-10-02 00:00'), [], [$two]));
        // The tournament of the 3rd and the 4th: member:1 and member:3 played away, named twice.
        self::assertTrue($kit->progression->excuse(new Excuse('tournament', $this->at('2026-11-03 00:00'), $this->at('2026-11-05 00:00'), ['daily'], [$one, $three, $one])));
        self::assertEquals([$one, $three], $kit->progression->excuses()[1]->members);
        self::assertSame(['tournament'], array_map(static fn (Excuse $excuse): string => $excuse->key, $kit->progression->excusesOf($three)));
        self::assertSame(['league'], array_map(static fn (Excuse $excuse): string => $excuse->key, $kit->progression->excusesOf($two)));
        self::assertSame([], $kit->progression->excusesOf($this->ref('member:4')));

        $kit->clock->set('2026-11-05 12:00 UTC');
        self::assertSame(1, $kit->progression->sweep());
        self::assertSame(['broken daily member:2 1 20759 2026-11-05 12:00'], $this->told($kit, 'broken'));
        self::assertSame([1, 1, 0], array_map(static fn (ResourceReference $member): int => $kit->progression->streak($member, 'daily')->current, [$one, $three, $two]));
    }

    public function testErasingAMemberTakesThemOutOfTheExcusesThatNameThem(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->progression->excuse(new Excuse('pair', $this->at('2026-11-03 00:00'), $this->at('2026-11-04 00:00'), [], [$one, $two]));
        $kit->progression->excuse(new Excuse('alone', $this->at('2026-11-03 00:00'), $this->at('2026-11-04 00:00'), [], [$one]));
        $kit->progression->excuse(new Excuse('site', $this->at('2026-11-03 00:00'), $this->at('2026-11-04 00:00')));

        self::assertSame(2, $kit->progression->erase($one)->streaks);
        self::assertEquals([[$two], []], array_map(static fn (Excuse $excuse): array => $excuse->members, $kit->progression->excuses()));
        self::assertSame(['pair', 'site'], array_map(static fn (Excuse $excuse): string => $excuse->key, $kit->progression->excuses()));
    }

    public function testInvitationsAreMadeUnderTheLockOfBothMembers(): void
    {
        $lock = new InMemorySharedStreakLock();
        $kit = $this->kit(sharedLock: $lock);
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];

        // Within the work held for either member, their invitation is refused: it waits for the same lock.
        foreach ([$one, $two] as $member) {
            try {
                $lock->hold([$member], static fn (): SharedStreak => $kit->progression->invite('s1', 'daily', $one, $two));
                self::fail('The invitation went through the lock of '.$member->toString().'.');
            } catch (LogicException $logicException) {
                self::assertSame(\sprintf('The shared streaks of "%s" are already being changed in this process.', $member->toString()), $logicException->getMessage());
            }
        }

        self::assertNull($kit->streakStore->shared('s1'));
    }

    public function testASharedStreakCountsFromItsAcceptanceInBothMembersDays(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->record('a1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('b1', 'member:2', 'game.played', '2026-11-02 11:00', context: ['timezone' => 'Asia/Tokyo']);
        $kit->progression->invite('s1', 'daily', $one, $two);
        // 20:00 UTC on the 2nd is the 3rd in Tokyo: the 2nd does not count.
        $kit->clock->set('2026-11-02 20:00 UTC');
        $kit->progression->accept('s1', $two);
        $kit->record('a2', 'member:1', 'game.played', '2026-11-03 10:00');
        $kit->record('b2', 'member:2', 'game.played', '2026-11-03 05:00', context: ['timezone' => 'Asia/Tokyo']);

        // 20:00 UTC on the 3rd: the 4th has begun in Tokyo, not in UTC; the run is on.
        $kit->clock->set('2026-11-03 20:00 UTC');
        self::assertSame([1, 20760], [$this->shared($kit, 's1')->current, $this->shared($kit, 's1')->start]);
        // The 4th forgiven, the 5th missed in UTC.
        $kit->clock->set('2026-11-06 01:00 UTC');
        self::assertSame(0, $this->shared($kit, 's1')->current);
    }

    public function testSharingIsRefused(): void
    {
        $kit = $this->kit(sharedLimit: 2);
        [$one, $two, $three] = [$this->ref('member:1'), $this->ref('member:2'), $this->ref('member:3')];
        $kit->progression->invite('s1', 'daily', $one, $two);

        $refusals = [
            'The two members already share the streak "daily".' => static fn (Progression $progression): SharedStreak => $progression->invite('s2', 'daily', $two, $one),
            'A shared streak is already kept under "s1".' => static fn (Progression $progression): SharedStreak => $progression->invite('s1', 'weekly', $one, $three),
            'The member has no invitation "s1" to accept.' => static fn (Progression $progression): SharedStreak => $progression->accept('s1', $one),
            'The member has no invitation "s9" to accept.' => static fn (Progression $progression): SharedStreak => $progression->accept('s9', $two),
        ];

        foreach ($refusals as $message => $refused) {
            try {
                $refused($kit->progression);
                self::fail('It was not refused.');
            } catch (StreakRefused $exception) {
                self::assertSame($message, $exception->getMessage());
            }
        }

        $kit->progression->accept('s1', $two);

        try {
            $kit->progression->accept('s1', $two);
            self::fail('It was not refused.');
        } catch (StreakRefused $streakRefused) {
            self::assertSame('The member has no invitation "s1" to accept.', $streakRefused->getMessage());
        }

        $kit->progression->invite('s2', 'weekly', $one, $two);
        self::assertSame(['s1', 's2'], array_map(static fn (SharedStreakStatus $status): string => $status->shared->key, $kit->progression->sharedStreaks($one)));

        foreach ([[$one, $three], [$three, $two]] as [$inviter, $invitee]) {
            try {
                $kit->progression->invite('s3', 'club', $inviter, $invitee);
                self::fail('It was not refused.');
            } catch (StreakRefused $exception) {
                self::assertSame('A member shares at most 2 streaks.', $exception->getMessage());
            }
        }

        self::assertFalse($kit->progression->leave('s2', $three));
        self::assertFalse($kit->progression->leave('s9', $one));
        self::assertTrue($kit->progression->leave('s2', $two));
        self::assertNull($kit->progression->sharedStreak('s2'));
        self::assertSame('s3', $kit->progression->invite('s3', 'club', $three, $two)->key);
        self::assertEquals(new StreakStatus('club'), $this->shared($kit, 's3'));
    }

    public function testNoStreakIsSharedUnderALimitOfZero(): void
    {
        $kit = $this->kit(sharedLimit: 0);

        $this->expectExceptionObject(StreakRefused::because('A member shares at most 0 streaks.'));

        $kit->progression->invite('s1', 'daily', $this->ref('member:1'), $this->ref('member:2'));
    }

    public function testAUnitKeptForOneMemberAndPlayedByTheOtherKeepsASharedStreak(): void
    {
        $kit = $this->kit();
        [$one, $two] = [$this->ref('member:1'), $this->ref('member:2')];
        $kit->clock->set('2026-11-01 12:00 UTC');
        $kit->progression->invite('s1', 'club', $one, $two);
        $kit->progression->accept('s1', $two);

        // Both play on Monday and Friday; on Wednesday member:1 had the day frozen, member:2 played.
        foreach (['2026-11-02', '2026-11-06'] as $day) {
            $kit->record('a'.$day, 'member:1', 'session.played', $day.' 10:00');
            $kit->record('b'.$day, 'member:2', 'session.played', $day.' 11:00');
        }

        $kit->progression->freeze($one, 'club', $this->at('2026-11-04 12:00'));
        $kit->record('b4', 'member:2', 'session.played', '2026-11-04 11:00');
        $kit->clock->set('2026-11-07 12:00 UTC');

        self::assertSame([2, 20759, 20763], [$this->shared($kit, 's1')->current, $this->shared($kit, 's1')->start, $this->shared($kit, 's1')->lastActive]);
    }

    public function testExcusesOfSeveralDaysAddUp(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'session.played', '2026-11-02 19:00');
        // Wednesday to Friday, then the next Monday.
        $kit->progression->excuse(new Excuse('closure', $this->at('2026-11-04 00:00'), $this->at('2026-11-07 00:00'), ['club']));
        $kit->progression->excuse(new Excuse('outage', $this->at('2026-11-09 08:00'), $this->at('2026-11-09 09:00'), ['club']));
        $kit->record('k2', 'member:1', 'session.played', '2026-11-11 19:00');

        self::assertSame(2, $kit->progression->streak($this->ref('member:1'), 'club')->current);
    }

    public function testASharedStreakOfAStreakGoneIsLeftOut(): void
    {
        $kit = $this->kit();
        $kit->streakStore->share(new SharedStreak('s1', 'retired', $this->ref('member:1'), $this->ref('member:2'), $this->at('2026-11-02 10:00')));
        $kit->progression->invite('s2', 'daily', $this->ref('member:1'), $this->ref('member:2'));

        self::assertSame(['s2'], array_map(static fn (SharedStreakStatus $status): string => $status->shared->key, $kit->progression->sharedStreaks($this->ref('member:1'))));

        $this->expectException(UnknownStreak::class);

        $kit->progression->sharedStreak('s1');
    }

    public function testAWrongSharedLimit(): void
    {
        $this->expectExceptionObject(InvalidProgression::because('A member shares 0 streaks or more; -1 is not.'));

        $this->kit(sharedLimit: -1);
    }

    public function testTheReminderIsOfferedWhenARunBegins(): void
    {
        $kit = $this->kit();
        $kit->progression->remindAt($this->ref('member:2'), 'daily', '20:00');

        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('k2', 'member:2', 'game.played', '2026-11-02 10:00');
        $kit->record('k3', 'member:1', 'game.played', '2026-11-03 10:00');
        // The 4th forgiven by the grace, the 5th missed: the run of the 6th is a new one, which the gesture finds broken.
        $kit->record('k4', 'member:1', 'game.played', '2026-11-06 10:00');
        $kit->record('k5', 'member:1', 'game.played', '2026-11-07 10:00');

        self::assertSame([
            'started daily member:1 20759 2026-11-02 10:00',
            'started weekly member:1 2966 2026-11-02 10:00',
            'started weekly member:2 2966 2026-11-02 10:00',
            'started daily member:1 20763 2026-11-06 10:00 resumed',
        ], $this->told($kit, 'started'));
    }

    public function testTheReminderIsOfferedWhenARunBeginsAfterTheSweepFoundTheLastOneBroken(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->clock->set('2026-11-05 12:00 UTC');
        self::assertSame(1, $kit->progression->sweep());
        self::assertSame(0, $kit->progression->streak($this->ref('member:1'), 'daily')->current);

        $kit->record('k2', 'member:1', 'game.played', '2026-11-08 10:00');
        $kit->record('k3', 'member:1', 'game.played', '2026-11-09 10:00');
        $kit->progression->remindAt($this->ref('member:1'), 'daily', '20:00');
        $kit->clock->set('2026-11-12 12:00 UTC');
        $kit->progression->sweep();
        $kit->record('k4', 'member:1', 'game.played', '2026-11-12 10:00');

        // The run of the 12th begins too, but the member has turned the reminder on: there is nothing left to offer.
        self::assertSame(['started daily member:1 20759 2026-11-02 10:00', 'started daily member:1 20765 2026-11-08 10:00 resumed'], $this->told($kit, 'started daily'));
    }

    public function testARunThatGoesOnIsNotBegunAgain(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        // The 3rd forgiven by the grace: the run goes on, whatever the gestures that come.
        $kit->record('k2', 'member:1', 'game.played', '2026-11-04 10:00');
        $kit->record('k3', 'member:1', 'game.played', '2026-11-04 18:00');

        self::assertSame(['started daily member:1 20759 2026-11-02 10:00'], $this->told($kit, 'started daily'));
    }

    public function testAGestureTakenBackAndMadeAgainBeginsTheRunAgain(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->clock->set('2026-11-05 12:00 UTC');
        $kit->progression->sweep();
        $kit->record('k2', 'member:1', 'game.played', '2026-11-08 10:00');
        $kit->recorder->clear();
        $kit->journal->cancel('k2');
        self::assertSame([], $kit->recorder->told);

        // Taken back, the run of the 8th is gone; made again, it begins once more.
        $kit->record('k3', 'member:1', 'game.played', '2026-11-08 11:00');

        self::assertSame(['started daily member:1 20765 2026-11-08 11:00 resumed'], $this->told($kit, 'started daily'));
    }

    public function testTheReminderOfAStreakInDanger(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00', context: ['timezone' => 'America/Toronto']);

        self::assertNull($kit->progression->reminder($member, 'daily'));
        $kit->progression->remindAt($member, 'daily', '19:30');
        self::assertSame('19:30', $kit->progression->reminder($member, 'daily'));
        $kit->progression->remindAt($member, 'club', '23:59');
        self::assertSame('23:59', $kit->progression->reminder($member, 'club'));
        $kit->progression->remindAt($member, 'weekly', '01:00');
        self::assertSame('01:00', $kit->progression->reminder($member, 'weekly'));
        $kit->progression->stopReminding($member, 'weekly');

        // 19:29 in Toronto on the 3rd, then 19:30: told once.
        $kit->clock->set('2026-11-04 00:29 UTC');
        self::assertSame(0, $kit->progression->remind());
        $kit->clock->set('2026-11-04 00:30 UTC');
        self::assertSame(1, $kit->progression->remind());
        $kit->clock->set('2026-11-04 03:00 UTC');
        self::assertSame(0, $kit->progression->remind());
        self::assertSame(['danger daily member:1 1 20760 1 2026-11-04 00:30'], $this->told($kit, 'danger'));

        // Changed, the reminder keeps the day it was told for.
        $kit->progression->remindAt($member, 'daily', '21:00');
        self::assertSame(0, $kit->progression->remind());

        // The 4th played: nothing to tell; the 5th frozen: nothing either.
        $kit->record('k2', 'member:1', 'game.played', '2026-11-04 15:00', context: ['timezone' => 'America/Toronto']);
        $kit->clock->set('2026-11-05 02:00 UTC');
        self::assertSame(0, $kit->progression->remind());
        $kit->progression->freeze($member, 'daily', $this->at('2026-11-05 12:00'));
        $kit->clock->set('2026-11-06 02:00 UTC');
        self::assertSame(0, $kit->progression->remind());

        // The run broke on the 6th: nothing left to save.
        $kit->clock->set('2026-11-08 02:00 UTC');
        self::assertSame(0, $kit->progression->remind());

        self::assertTrue($kit->progression->stopReminding($member, 'daily'));
        self::assertFalse($kit->progression->stopReminding($member, 'daily'));
        self::assertNull($kit->progression->reminder($member, 'daily'));
    }

    public function testEachMemberIsRemindedInTurn(): void
    {
        $kit = $this->kit();

        foreach (['member:1', 'member:2', 'member:3', 'member:4'] as $index => $member) {
            $kit->record('k'.$index, $member, 'game.played', '2026-11-02 10:00');
        }

        // member:1's time has not come, member:2 played today: neither is told, and the others still are.
        $kit->progression->remindAt($this->ref('member:1'), 'daily', '23:00');
        $kit->progression->remindAt($this->ref('member:2'), 'daily', '20:00');
        $kit->progression->remindAt($this->ref('member:3'), 'daily', '20:00');
        $kit->record('k9', 'member:2', 'game.played', '2026-11-03 10:00');
        $kit->progression->remindAt($this->ref('member:4'), 'daily', '20:00');
        $kit->clock->set('2026-11-03 21:00 UTC');

        self::assertSame(2, $kit->progression->remind());
        self::assertSame(['danger daily member:3 1 20760 1 2026-11-03 21:00', 'danger daily member:4 1 20760 1 2026-11-03 21:00'], $this->told($kit, 'danger'));
    }

    public function testAKeeperWithoutObserverRemindsInSilence(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->progression->remindAt($member, 'daily', '20:00');
        $kit->clock->set('2026-11-03 21:00 UTC');

        self::assertSame(1, new StreakKeeper($kit->streaks, $kit->streakStore)->remind($kit->clock->now()));
        self::assertSame(20760, $kit->streakStore->reminder('daily', $member)?->lastUnit);
    }

    public function testAReminderAnObserverFailedToTakeIsGivenAgain(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->progression->remindAt($member, 'daily', '20:00');
        $kit->clock->set('2026-11-03 20:00 UTC');
        $kit->recorder->failures = 1;

        try {
            $kit->progression->remind();
            self::fail('The observer did not fail.');
        } catch (RuntimeException) {
        }

        self::assertNull($kit->streakStore->reminder('daily', $member)?->lastUnit);
        self::assertSame(1, $kit->progression->remind());
        self::assertSame(20760, $kit->streakStore->reminder('daily', $member)?->lastUnit);
    }

    public function testAReminderInADayThatStartsLater(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00', context: ['day_start' => '04:00']);
        $kit->progression->remindAt($member, 'daily', '01:00');

        // 23:00 on the 3rd is before 01:00 in a day that starts at 04:00; 01:00 on the 4th still belongs to the 3rd.
        $kit->clock->set('2026-11-03 23:00 UTC');
        self::assertSame(0, $kit->progression->remind());
        $kit->clock->set('2026-11-04 01:00 UTC');
        self::assertSame(1, $kit->progression->remind());
        self::assertSame(['danger daily member:1 1 20760 1 2026-11-04 01:00'], $this->told($kit, 'danger'));

        // 03:59, still the 3rd, told already; 04:00 opens the 4th, the reminder of 01:00 waits.
        $kit->clock->set('2026-11-04 03:59 UTC');
        self::assertSame(0, $kit->progression->remind());
        $kit->clock->set('2026-11-04 04:00 UTC');
        self::assertSame(0, $kit->progression->remind());
    }

    public function testAWeeklyReminderComesOnTheLastDayAndAScheduledOneOnItsDays(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('k2', 'member:1', 'session.played', '2026-11-04 10:00');
        $kit->progression->remindAt($member, 'weekly', '18:00');
        $kit->progression->remindAt($member, 'club', '18:00');

        // Saturday the 14th: neither the last day of the week nor a club day; Sunday the 15th: the week's last day.
        $kit->clock->set('2026-11-14 18:00 UTC');
        self::assertSame(0, $kit->progression->remind());
        $kit->clock->set('2026-11-15 18:00 UTC');
        self::assertSame(1, $kit->progression->remind());
        // Friday the 6th: a club day missed so far.
        $kit->clock->set('2026-11-06 18:00 UTC');
        self::assertSame(1, $kit->progression->remind());

        self::assertSame(['danger weekly member:1 1 2967 1 2026-11-15 18:00', 'danger club member:1 1 20763 0 2026-11-06 18:00'], $this->told($kit, 'danger'));
    }

    public function testAWrongReminder(): void
    {
        $this->expectExceptionObject(InvalidProgression::because('A reminder is at a time written HH:MM; "8pm" is not one.'));

        $this->kit()->progression->remindAt($this->ref('member:1'), 'daily', '8pm');
    }

    public function testTheMembersPausesRemindersAndSharedStreaksAreErased(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $kit->clock->set('2026-11-02 10:00 UTC');
        $kit->progression->pause($member, 'daily', $this->at('2026-11-03 00:00'), $this->at('2026-11-04 00:00'));
        $kit->progression->remindAt($member, 'daily', '20:00');
        $kit->progression->invite('s1', 'daily', $this->ref('member:2'), $member);

        self::assertSame(3, $kit->progression->erase($member)->streaks);
        self::assertSame([], $kit->progression->sharedStreaks($this->ref('member:2')));
        self::assertInstanceOf(Reminder::class, new Reminder('daily', $member, 0));
    }

    private function kit(int $sharedLimit = Progression::SHARED_LIMIT, SharedStreakLock $sharedLock = new InMemorySharedStreakLock()): Kit
    {
        return new Kit(Tracks::fromArray([], 'UTC'), StreakRules::fromArray([
            'daily' => ['verbs' => ['game.played'], 'grace' => ['allowed' => 1, 'window' => 7], 'catch_up' => '06:00', 'pause_per_year' => 3],
            'weekly' => ['verbs' => ['game.played'], 'unit' => 'week', 'grace' => ['allowed' => 1, 'window' => 4]],
            'club' => ['verbs' => ['session.played'], 'schedule' => ['mon', 'wed', 'fri']],
        ], 'UTC'), new ContextTimezone('timezone', new DateTimeZone('UTC')), dayStarts: new ContextDayStart('day_start'), sharedLimit: $sharedLimit, sharedLock: $sharedLock);
    }

    /**
     * Records an activity that occurred at one moment and reached the journal at another.
     */
    private function late(Kit $kit, string $key, string $occurredAt, string $recordedAt): void
    {
        $kit->clock->set($recordedAt.' UTC');
        $kit->journal->record(Activity::of($key, 'member:1', 'game.played', $this->at($occurredAt)));
    }

    /**
     * @return list<string>
     */
    private function told(Kit $kit, string $what): array
    {
        return array_values(array_filter($kit->recorder->told, static fn (string $told): bool => str_starts_with($told, $what.' ')));
    }

    /**
     * The run the shared streak was last seen on, and the last unit both members were active.
     *
     * @return array{int, ?int}
     */
    private function sharedRun(Kit $kit, string $key): array
    {
        $shared = $kit->streakStore->shared($key);
        self::assertNotNull($shared);

        return [$shared->current, $shared->lastActive];
    }

    private function shared(Kit $kit, string $key): StreakStatus
    {
        $shared = $kit->progression->sharedStreak($key);
        self::assertNotNull($shared);

        return $shared->status;
    }

    private function ref(string $reference): ResourceReference
    {
        return ResourceReference::fromString($reference);
    }

    private function at(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }

    public function testAPauseEndsOnItsDayWhereTheClocksChangeAtMidnight(): void
    {
        $kit = $this->kit();
        $member = $this->ref('member:1');
        $zone = new DateTimeZone('America/Havana');
        $kit->record('k1', 'member:1', 'game.played', '2026-03-06 15:00', context: ['timezone' => 'America/Havana']);
        $kit->clock->set('2026-03-06 16:00 UTC');

        self::assertSame(1, $kit->progression->pause($member, 'daily', new DateTimeImmutable('2026-03-07', $zone), new DateTimeImmutable('2026-03-08', $zone)));
    }
}

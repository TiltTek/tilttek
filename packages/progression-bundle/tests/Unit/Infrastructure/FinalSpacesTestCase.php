<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\Experience\Gain;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Store\Total;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakState;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalExperienceStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheExperienceOfASubjectIsNeverThatOfAnother(): void
    {
        $store = new DbalExperienceStore($this->connection);
        $gain = $this->gain('a1', 'ann', 30);
        $other = $this->gain('a2', 'ann ', 4);
        $guild = new Gain('xp', 'game', ResourceReference::of('guild', 'g'), self::member('ann'), 'a3', 5, self::at(), '2026');
        array_map($store->add(...), [$gain, $other, $guild]);

        self::assertSame([4, 30], [$store->total('xp', self::member('ann '), '2026'), $store->total('xp', self::member('ann'), '2026')]);
        self::assertSame([4, 30], [$store->lifetime('xp', self::member('ann ')), $store->lifetime('xp', self::member('ann'))]);
        self::assertSame([4, 30], [$store->earned('xp', 'game', self::member('ann '), null, null), $store->earned('xp', 'game', self::member('ann'), null, null)]);
        self::assertEquals([new Total('xp', self::member('ann '), '2026', 4)], $store->seasons('xp', self::member('ann ')));
        self::assertEquals([new Total('xp', self::member('ann'), '2026', 30)], $store->seasons('xp', self::member('ann')));
        self::assertEquals([$other], $store->undelivered(self::member('ann ')));
        self::assertEquals([$gain], $store->undelivered(self::member('ann')));
        self::assertEquals([$gain], $store->of(self::member('ann')));
        self::assertEquals([$other], $store->ofMember(self::member('ann ')));
        self::assertEquals([$gain, $guild], $store->ofMember(self::member('ann')));

        self::assertSame(1, $store->eraseMember(self::member('ann ')));
        self::assertEquals([$gain, $guild], $store->ofMember(self::member('ann')));
        self::assertSame(2, $store->eraseMember(self::member('ann')));
    }

    public function testTheTotalsOfTwoSubjectsAreNeverAddedUp(): void
    {
        $store = new DbalExperienceStore($this->connection);
        array_map($store->add(...), [$this->gain('a1', 'ann', 30), $this->gain('a2', 'ann ', 4, '2026-11-13 20:00')]);

        $all = $store->totalsSince(null);
        self::assertCount(2, $all);
        self::assertContainsEquals(new Total('xp', self::member('ann'), '2026', 30), $all);
        self::assertContainsEquals(new Total('xp', self::member('ann '), '2026', 4), $all);
        self::assertEquals([new Total('xp', self::member('ann '), '2026', 4)], $store->totalsSince(self::at('2026-11-13')));
    }

    public function testTheMilestonesOfASubjectAreNeverThoseOfAnother(): void
    {
        $store = new DbalMilestoneStore($this->connection);
        $reached = self::reached(self::member('ann'), 'ann');
        $guild = self::reached(ResourceReference::of('guild', 'g'), 'ann');
        self::assertTrue($store->reach($reached));
        self::assertFalse($store->reach($reached));
        self::assertTrue($store->reach($guild));

        $this->assertRefused(static fn (): bool => $store->reach(self::reached(self::member('ann '), 'ann ')));
        self::assertSame([], $store->undelivered(self::member('ann ')));
        self::assertSame([], $store->of(self::member('ann ')));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        $store->markDelivered(self::reached(self::member('ann '), 'ann '));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals([$reached], $store->undelivered(self::member('ann')));
        $store->markDelivered($reached);
        self::assertSame([], $store->undelivered(self::member('ann')));
        self::assertEquals([$reached], $store->of(self::member('ann')));
        self::assertEqualsCanonicalizing([$reached, $guild], $store->ofMember(self::member('ann')));
        self::assertSame(2, $store->eraseMember(self::member('ann')));
    }

    public function testTheDaysOfAStreakAreNeverThoseOfAnotherMember(): void
    {
        $store = new DbalStreakStore($this->connection);
        $store->add(new StreakGesture('daily', self::member('ann'), 'a1', 10, self::at()));

        foreach ([$store->freeze(...), $store->pause(...)] as $write) {
            self::assertTrue($write('daily', self::member('ann'), 10));
            self::assertFalse($write('daily', self::member('ann'), 10));
            $this->assertRefused(static fn (): bool => $write('daily', self::member('ann '), 10));
            self::assertTrue($write('daily', self::member('ann '), 11));
        }

        self::assertSame([[], [11], [11]], [$store->units('daily', self::member('ann ')), $store->frozen('daily', self::member('ann ')), $store->paused('daily', self::member('ann '))]);
        self::assertSame([[10], [10], [10]], [$store->units('daily', self::member('ann')), $store->frozen('daily', self::member('ann')), $store->paused('daily', self::member('ann'))]);
        self::assertFalse($store->thaw('daily', self::member('ann '), 10));
        self::assertFalse($store->unpause('daily', self::member('ann '), 10));

        $store->eraseMember(self::member('ann '));
        self::assertSame([[10], [10], [10]], [$store->units('daily', self::member('ann')), $store->frozen('daily', self::member('ann')), $store->paused('daily', self::member('ann'))]);
        self::assertTrue($store->thaw('daily', self::member('ann'), 10));
        self::assertTrue($store->unpause('daily', self::member('ann'), 10));
    }

    public function testAnExcuseIsLiftedByItsVeryKey(): void
    {
        $store = new DbalStreakStore($this->connection);
        $excuse = new Excuse('storm', self::at(), self::at('2026-11-14'), [], [self::member('ann'), self::member('bo')]);
        self::assertTrue($store->excuse($excuse));
        self::assertFalse($store->excuse($excuse));

        $this->assertRefused(static fn (): bool => $store->excuse(new Excuse('storm ', self::at(), self::at('2026-11-14'))));
        self::assertFalse($store->lift('storm '));
        $store->eraseMember(self::member('ann '));
        self::assertEquals([$excuse], $store->excuses());

        $store->eraseMember(self::member('ann'));
        self::assertEquals([new Excuse('storm', self::at(), self::at('2026-11-14'), [], [self::member('bo')])], $store->excuses());
        self::assertTrue($store->lift('storm'));
    }

    public function testASharedStreakIsReadAndChangedByItsVeryKeyAndMembers(): void
    {
        $store = new DbalStreakStore($this->connection);
        $shared = new SharedStreak('s1', 'daily', self::member('ann'), self::member('bo'), self::at());
        self::assertTrue($store->share($shared));
        self::assertFalse($store->share($shared));

        $this->assertRefused(static fn (): bool => $store->share(new SharedStreak('s1 ', 'daily', self::member('cy'), self::member('di'), self::at())));
        self::assertNull($store->shared('s1 '));
        self::assertFalse($store->acceptShared('s1 ', self::at()));
        self::assertFalse($store->unshare('s1 '));
        $store->seeShared('s1 ', 9, 9);
        self::assertSame([], $store->sharedWith(self::member('ann ')));
        self::assertSame([], $store->sharedWith(self::member('bo ')));
        $store->eraseMember(self::member('ann '));
        self::assertEquals($shared, $store->shared('s1'));

        $store->seeShared('s1', 2, 11);
        self::assertTrue($store->acceptShared('s1', self::at()));
        $seen = new SharedStreak('s1', 'daily', self::member('ann'), self::member('bo'), self::at(), self::at(), 2, 11);
        self::assertEquals([$seen], $store->sharedWith(self::member('ann')));
        self::assertEquals([$seen], $store->sharedWith(self::member('bo')));
        self::assertTrue($store->unshare('s1'));
        $store->share($shared);
        self::assertSame(1, $store->eraseMember(self::member('bo')));
    }

    public function testTheReminderAndTheStateOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalStreakStore($this->connection);
        $reminder = new Reminder('daily', self::member('ann'), 60);
        $state = new StreakState('daily', self::member('ann'), 3, 4, 8, 10, 'UTC');
        $store->remind($reminder);
        $store->remind($reminder);
        $store->save($state);
        $store->save($state);

        $this->assertRefused(static fn () => $store->remind(new Reminder('daily', self::member('ann '), 90)));
        $this->assertRefused(static fn () => $store->save(new StreakState('daily', self::member('ann '), 1, 1, 10, 10, 'UTC')));
        self::assertNull($store->reminder('daily', self::member('ann ')));
        self::assertNull($store->state('daily', self::member('ann ')));
        $store->markReminded(new Reminder('daily', self::member('ann '), 60), 10);
        self::assertFalse($store->stopReminding('daily', self::member('ann ')));
        $store->discard('daily', self::member('ann '));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals($reminder, $store->reminder('daily', self::member('ann')));
        self::assertEquals($state, $store->state('daily', self::member('ann')));
        $store->markReminded($reminder, 10);
        self::assertSame(10, $store->reminder('daily', self::member('ann'))?->lastUnit);
        self::assertTrue($store->stopReminding('daily', self::member('ann')));
        $store->discard('daily', self::member('ann'));
        self::assertNull($store->state('daily', self::member('ann')));
    }

    private function gain(string $activity, string $member, int $amount, string $at = '2026-11-12 20:00'): Gain
    {
        return new Gain('xp', 'game', self::member($member), self::member($member), $activity, $amount, self::at($at), '2026');
    }

    private static function reached(ResourceReference $subject, string $member): ReachedMilestone
    {
        return new ReachedMilestone('xp', 'level-2', $subject, self::member($member), '2026', self::at(), 'a1');
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (IdentifierTaken $identifierTaken) {
            self::assertStringContainsString('final spaces', $identifierTaken->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Lock;

use LogicException;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Tilttek\Progression\Lock\InMemorySharedStreakLock;
use Tilttek\Progression\Lock\SymfonySharedStreakLock;
use Tilttek\Progression\Tests\Unit\Fixture\RecordingLockStore;

#[CoversClass(InMemorySharedStreakLock::class)]
#[CoversClass(SymfonySharedStreakLock::class)]
final class SharedStreakLockTest extends TestCase
{
    public function testTheInMemoryLockRunsTheWorkAndGivesBackItsResult(): void
    {
        self::assertSame(42, new InMemorySharedStreakLock()->hold([self::member('1'), self::member('2')], static fn (): int => 42));
    }

    public function testTheInMemoryLockRefusesAMemberWhoseWorkRuns(): void
    {
        $lock = new InMemorySharedStreakLock();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('The shared streaks of "member:2" are already being changed in this process.');

        $lock->hold([self::member('1'), self::member('2')], static fn (): mixed => $lock->hold([self::member('3'), self::member('2')], static fn (): int => 1));
    }

    public function testTheInMemoryLockLetsOtherMembersInAndNamesAMemberOnce(): void
    {
        $lock = new InMemorySharedStreakLock();

        self::assertSame(2, $lock->hold([self::member('1'), self::member('1')], static fn (): int => $lock->hold([self::member('2')], static fn (): int => 2)));
    }

    public function testTheInMemoryLockIsReleasedAfterAReturnAndAnException(): void
    {
        $lock = new InMemorySharedStreakLock();
        $lock->hold([self::member('1')], static fn (): int => 1);

        try {
            $lock->hold([self::member('1'), self::member('2')], static fn (): never => throw new RuntimeException('failed'));
        } catch (RuntimeException) {
        }

        // A member held by another work is left held when the work that waited for them gives up.
        self::assertSame(3, $lock->hold([self::member('2')], static fn (): int => $lock->hold([self::member('1')], static fn (): int => 3)));
    }

    public function testTheInMemoryLockLeavesTheMembersOfTheWorkAroundItHeld(): void
    {
        $lock = new InMemorySharedStreakLock();

        $this->expectExceptionMessageIsOrContains('The shared streaks of "member:1" are already being changed in this process.');

        $lock->hold([self::member('1')], static function () use ($lock): void {
            $lock->hold([self::member('2')], static fn (): int => 2);
            $lock->hold([self::member('1')], static fn (): int => 1);
        });
    }

    public function testTheSymfonyLockHoldsEveryMemberInTheOrderOfTheirNamesWhileTheWorkRuns(): void
    {
        $store = new RecordingLockStore();
        $lock = new SymfonySharedStreakLock(new LockFactory($store));
        [$one, $two] = [SymfonySharedStreakLock::resource(self::member('1')), SymfonySharedStreakLock::resource(self::member('2'))];
        [$first, $second] = $one < $two ? [$one, $two] : [$two, $one];

        $seen = $lock->hold([self::member('2'), self::member('1'), self::member('2')], static fn (): array => $store->calls);

        // Waited for, not tried once: a member held elsewhere holds the invitation back rather than letting it through.
        self::assertSame(['wait '.$first, 'wait '.$second], $seen);
        self::assertSame(['wait '.$first, 'wait '.$second, 'delete '.$first, 'delete '.$second], $store->calls);
    }

    public function testTheSymfonyLockWaitsForAMemberHeldElsewhere(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $lock = new SymfonySharedStreakLock($factory);
        $resource = SymfonySharedStreakLock::resource(self::member('1'));

        $held = $lock->hold([self::member('1')], static fn (): bool => !$factory->createLock($resource)->acquire());

        self::assertTrue($held);
        self::assertTrue($factory->createLock($resource)->acquire());
    }

    public function testTheSymfonyLockReleasesWhatItHeldAfterAnException(): void
    {
        $store = new RecordingLockStore();
        $lock = new SymfonySharedStreakLock(new LockFactory($store));

        try {
            $lock->hold([self::member('1'), self::member('2')], static fn (): never => throw new RuntimeException('failed'));
        } catch (RuntimeException $runtimeException) {
            self::assertSame('failed', $runtimeException->getMessage());
        }

        self::assertCount(2, array_filter($store->calls, static fn (string $call): bool => str_starts_with($call, 'delete ')));
    }

    public function testTheSymfonyLockOfAMemberIsNamedFromAHashOfTheirReference(): void
    {
        self::assertSame('tilttek_progression.shared.'.hash('sha256', 'member:1'), SymfonySharedStreakLock::resource(self::member('1')));
        self::assertSame(30.0, SymfonySharedStreakLock::TTL);
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}

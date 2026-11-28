<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Tests\Unit;

use LogicException;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Tilttek\Kudos\Lock\InMemoryGiverLock;
use Tilttek\Kudos\Lock\SymfonyGiverLock;
use Tilttek\Kudos\Tests\Unit\Fixture\ConflictingLockStore;

#[CoversClass(InMemoryGiverLock::class)]
#[CoversClass(SymfonyGiverLock::class)]
final class GiverLockTest extends TestCase
{
    public function testTheInMemoryLockRunsTheWorkAndGivesBackItsResult(): void
    {
        self::assertSame(42, new InMemoryGiverLock()->hold(self::member('1'), static fn (): int => 42));
    }

    public function testTheInMemoryLockRefusesTheSameGiverWhileTheirWorkRuns(): void
    {
        $lock = new InMemoryGiverLock();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('The thanks of "member:1" are already being given in this process.');

        $lock->hold(self::member('1'), static fn (): mixed => $lock->hold(self::member('1'), static fn (): int => 1));
    }

    public function testTheInMemoryLockLetsAnotherGiverIn(): void
    {
        $lock = new InMemoryGiverLock();

        self::assertSame(2, $lock->hold(self::member('1'), static fn (): int => $lock->hold(self::member('2'), static fn (): int => 2)));
    }

    public function testTheInMemoryLockIsReleasedAfterAReturnAndAnException(): void
    {
        $lock = new InMemoryGiverLock();
        $lock->hold(self::member('1'), static fn (): int => 1);

        try {
            $lock->hold(self::member('1'), static fn (): never => throw new RuntimeException('failed'));
        } catch (RuntimeException) {
        }

        self::assertSame(3, $lock->hold(self::member('1'), static fn (): int => 3));
    }

    public function testTheSymfonyLockHoldsTheGiverWhileTheWorkRuns(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $lock = new SymfonyGiverLock($factory);
        $resource = SymfonyGiverLock::resource(self::member('1'));

        $held = $lock->hold(self::member('1'), static fn (): bool => !$factory->createLock($resource)->acquire());

        self::assertTrue($held);
        self::assertTrue($factory->createLock($resource)->acquire());
    }

    public function testTheSymfonyLockIsReleasedAfterAnException(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $lock = new SymfonyGiverLock($factory);

        try {
            $lock->hold(self::member('1'), static function (): int {
                throw new RuntimeException('failed');
            });
        } catch (RuntimeException $runtimeException) {
            self::assertSame('failed', $runtimeException->getMessage());
        }

        self::assertTrue($factory->createLock(SymfonyGiverLock::resource(self::member('1')))->acquire());
    }

    public function testTheSymfonyLockWaitsForAnotherProcessThenReleasesItselfAtTheEndOfTheWork(): void
    {
        $store = new ConflictingLockStore(2);
        $lock = new SymfonyGiverLock(new LockFactory($store));

        $seen = $lock->hold(self::member('1'), static fn (): array => [$store->saves, $store->deletes]);

        self::assertSame([3, 0], $seen);
        self::assertSame(1, $store->deletes);
    }

    public function testTheSymfonyLockReleasesItselfAtTheEndOfAFailingWork(): void
    {
        $store = new ConflictingLockStore(0);
        $lock = new SymfonyGiverLock(new LockFactory($store));

        try {
            $lock->hold(self::member('1'), static fn (): never => throw new RuntimeException('failed'));
        } catch (RuntimeException) {
        }

        self::assertSame(1, $store->deletes);
    }

    public function testTheSymfonyLockOfAGiverIsNamedFromAHashOfTheirReference(): void
    {
        self::assertSame('tilttek_kudos.giver.'.hash('sha256', 'member:1'), SymfonyGiverLock::resource(self::member('1')));
        self::assertSame(30.0, SymfonyGiverLock::TTL);
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}

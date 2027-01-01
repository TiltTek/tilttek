<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit\Infrastructure;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\PersistingStoreInterface;
use Symfony\Component\Lock\Store\InMemoryStore;
use Tilttek\ActivityBundle\Infrastructure\Lock\SymfonyProjectionLock;

#[CoversClass(SymfonyProjectionLock::class)]
final class SymfonyProjectionLockTest extends TestCase
{
    public function testAProjectionIsHeldByOneRunAtATime(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $lock = new SymfonyProjectionLock($factory);
        $other = new SymfonyProjectionLock($factory);

        $applied = $lock->hold('points', false, static function () use ($other): int {
            self::assertNull($other->hold('points', false, static fn (): int => self::fail('The lock was held.')));
            self::assertSame(2, $other->hold('badges', false, static fn (): int => 2));

            return 1;
        });

        self::assertSame(1, $applied);
        self::assertSame(3, $other->hold('points', true, static fn (): int => 3), 'The lock was released.');
    }

    public function testTheLockIsReleasedWhenTheWorkFails(): void
    {
        $lock = new SymfonyProjectionLock(new LockFactory(new InMemoryStore()));

        try {
            $lock->hold('points', false, static fn (): int => throw new RuntimeException('Stopped.'));
            self::fail('The failure was swallowed.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('Stopped.', $runtimeException->getMessage());
        }

        self::assertSame(1, $lock->hold('points', false, static fn (): int => 1));
    }

    public function testTheTimeToLiveStartsAgainAtEachBatch(): void
    {
        $store = new class implements PersistingStoreInterface {
            /**
             * @var list<array{string, ?float}>
             */
            public array $kept = [];

            private bool $saved = false;

            #[Override]
            public function save(Key $key): void
            {
                $this->saved = true;
            }

            #[Override]
            public function delete(Key $key): void
            {
                $this->saved = false;
            }

            #[Override]
            public function exists(Key $key): bool
            {
                return $this->saved;
            }

            #[Override]
            public function putOffExpiration(Key $key, float $ttl): void
            {
                $this->kept[] = [(string) $key, $ttl];
            }
        };
        $work = static function (Closure $refresh): int {
            $refresh();
            $refresh();

            return 0;
        };
        $name = 'tilttek_activity.projection.'.hash('sha256', 'points');

        new SymfonyProjectionLock(new LockFactory($store))->hold('points', false, $work);
        self::assertSame([[$name, 300.0], [$name, 300.0], [$name, 300.0]], $store->kept);

        $store->kept = [];
        new SymfonyProjectionLock(new LockFactory($store), 60.0)->hold('points', true, $work);
        self::assertSame([[$name, 60.0], [$name, 60.0], [$name, 60.0]], $store->kept);
    }
}

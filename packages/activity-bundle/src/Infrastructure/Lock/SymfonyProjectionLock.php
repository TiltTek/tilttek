<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Lock;

use Closure;
use Override;
use Symfony\Component\Lock\LockFactory;
use Tilttek\Activity\Contract\ProjectionLock;

/**
 * The lock of the projections on Symfony's lock factory, whose store is one that every process of the application
 * shares. Its time to live bounds how long a process that died keeps the others out; each batch starts it again.
 */
final readonly class SymfonyProjectionLock implements ProjectionLock
{
    /**
     * How long a lock is kept, in seconds, without a batch ending: longer than the slowest one.
     */
    public const float TTL = 300.0;

    public function __construct(
        private LockFactory $factory,
        private float $ttl = self::TTL,
    ) {
    }

    #[Override]
    public function hold(string $projection, bool $wait, Closure $work): ?int
    {
        $lock = $this->factory->createLock(self::resource($projection), $this->ttl, autoRelease: false);

        if (!$lock->acquire($wait)) {
            return null;
        }

        try {
            return $work(static function () use ($lock): void {
                $lock->refresh();
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * The name of a projection's lock: a hash, which fits any lock store.
     */
    public static function resource(string $projection): string
    {
        return 'tilttek_activity.projection.'.hash('sha256', $projection);
    }
}

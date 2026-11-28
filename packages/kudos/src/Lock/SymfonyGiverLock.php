<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Lock;

use Closure;
use Override;
use Phil\Resource\ResourceReference;
use Symfony\Component\Lock\LockFactory;
use Tilttek\Kudos\Contract\GiverLock;

/**
 * The lock of a giver on Symfony's lock factory: one lock per giver, named from a hash of their reference, waited for,
 * and released when the work ends, by the lock itself and not by its destruction. Its time to live bounds how long a
 * process that died keeps the others waiting. The factory's store is one every process of the application shares —
 * Redis, the database, or a directory on one host.
 */
final readonly class SymfonyGiverLock implements GiverLock
{
    /**
     * How long a lock is kept, in seconds, when the process that holds it does not release it.
     */
    public const float TTL = 30.0;

    public function __construct(private LockFactory $factory)
    {
    }

    #[Override]
    public function hold(ResourceReference $giver, Closure $work): mixed
    {
        $lock = $this->factory->createLock(self::resource($giver), self::TTL, autoRelease: false);
        $lock->acquire(true);

        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    /**
     * The name of a giver's lock: a hash of the reference, which fits any lock store and names no member.
     */
    public static function resource(ResourceReference $giver): string
    {
        return 'tilttek_kudos.giver.'.hash('sha256', $giver->toString());
    }
}

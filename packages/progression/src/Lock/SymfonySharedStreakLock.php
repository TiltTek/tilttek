<?php

declare(strict_types=1);

namespace Tilttek\Progression\Lock;

use Closure;
use Override;
use Phil\Resource\ResourceReference;
use Symfony\Component\Lock\LockFactory;
use Tilttek\Progression\Contract\SharedStreakLock;

/**
 * The lock of the members on Symfony's lock factory: one lock per member, named from a hash of their reference, waited
 * for in the order of their names — so that two invitations between the same members, made in opposite directions,
 * cannot each hold one lock and wait for the other —, and released when the work ends, by the locks themselves and not
 * by their destruction. Their time to live bounds how long a process that died keeps the others waiting. The factory's
 * store is one every process of the application shares — Redis, the database, or a directory on one host.
 */
final readonly class SymfonySharedStreakLock implements SharedStreakLock
{
    /**
     * How long a lock is kept, in seconds, when the process that holds it does not release it.
     */
    public const float TTL = 30.0;

    public function __construct(private LockFactory $factory)
    {
    }

    #[Override]
    public function hold(array $members, Closure $work): mixed
    {
        $resources = array_unique(array_map(self::resource(...), $members));
        sort($resources);
        $held = [];

        try {
            foreach ($resources as $resource) {
                $lock = $this->factory->createLock($resource, self::TTL, autoRelease: false);
                $lock->acquire(true);
                $held[] = $lock;
            }

            return $work();
        } finally {
            foreach ($held as $lock) {
                $lock->release();
            }
        }
    }

    /**
     * The name of a member's lock: a hash of the reference, which fits any lock store and names no member.
     */
    public static function resource(ResourceReference $member): string
    {
        return 'tilttek_progression.shared.'.hash('sha256', $member->toString());
    }
}

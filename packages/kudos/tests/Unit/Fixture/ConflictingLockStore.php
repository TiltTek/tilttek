<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Tests\Unit\Fixture;

use Override;
use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\PersistingStoreInterface;

/**
 * A lock store that refuses the first saves, as another process holding the lock would, and counts what it is asked.
 */
final class ConflictingLockStore implements PersistingStoreInterface
{
    public int $saves = 0;

    public int $deletes = 0;

    public function __construct(private readonly int $conflicts)
    {
    }

    #[Override]
    public function save(Key $key): void
    {
        ++$this->saves;

        if ($this->saves <= $this->conflicts) {
            throw new LockConflictedException();
        }
    }

    #[Override]
    public function delete(Key $key): void
    {
        ++$this->deletes;
    }

    #[Override]
    public function exists(Key $key): bool
    {
        return $this->saves > $this->conflicts && 0 === $this->deletes;
    }

    #[Override]
    public function putOffExpiration(Key $key, float $ttl): void
    {
    }
}

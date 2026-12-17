<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Fixture;

use Override;
use Symfony\Component\Lock\BlockingStoreInterface;
use Symfony\Component\Lock\Key;

/**
 * A lock store that writes down, in order, the locks it waits for, saves and deletes, and keeps them as a store in memory
 * would.
 */
final class RecordingLockStore implements BlockingStoreInterface
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    /**
     * @var array<string, true>
     */
    private array $held = [];

    #[Override]
    public function save(Key $key): void
    {
        $this->calls[] = 'save '.$key;
        $this->held[(string) $key] = true;
    }

    #[Override]
    public function waitAndSave(Key $key): void
    {
        $this->calls[] = 'wait '.$key;
        $this->held[(string) $key] = true;
    }

    #[Override]
    public function delete(Key $key): void
    {
        $this->calls[] = 'delete '.$key;
        unset($this->held[(string) $key]);
    }

    #[Override]
    public function exists(Key $key): bool
    {
        return isset($this->held[(string) $key]);
    }

    #[Override]
    public function putOffExpiration(Key $key, float $ttl): void
    {
    }
}

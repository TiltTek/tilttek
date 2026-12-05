<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit\Fixture;

use Closure;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\LarpCrafting\Contract\JobStoreInterface;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\Store\InMemoryJobStore;

/**
 * A store in memory that a test scripts: a call run once before the next save — another request saving first, a cut
 * —, and a blindness that finds nothing.
 */
final class ScriptedJobStore implements JobStoreInterface
{
    public readonly InMemoryJobStore $store;

    /** @var (Closure(Job): void)|null */
    public ?Closure $beforeSave = null;

    public bool $blind = false;

    public function __construct()
    {
        $this->store = new InMemoryJobStore();
    }

    #[Override]
    public function find(string $key): ?Job
    {
        return $this->blind ? null : $this->store->find($key);
    }

    #[Override]
    public function save(Job $job): void
    {
        $before = $this->beforeSave;
        $this->beforeSave = null;

        if ($before instanceof Closure) {
            $before($job);
        }

        $this->store->save($job);
    }

    #[Override]
    public function running(ResourceReference $holder): array
    {
        return $this->store->running($holder);
    }
}

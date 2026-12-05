<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Store;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\LarpCrafting\Contract\JobStoreInterface;
use Tilttek\LarpCrafting\Exception\JobConflict;
use Tilttek\LarpCrafting\Job;

/**
 * The crafts held in memory, for tests and for a process that keeps nothing.
 */
final class InMemoryJobStore implements JobStoreInterface
{
    /** @var array<string, Job> by key */
    private array $jobs = [];

    #[Override]
    public function find(string $key): ?Job
    {
        return $this->jobs[$key] ?? null;
    }

    #[Override]
    public function save(Job $job): void
    {
        $stored = $this->jobs[$job->key]->version ?? 0;

        if ($stored !== $job->version - 1) {
            throw JobConflict::at($job->key, $job->version - 1, $stored);
        }

        $this->jobs[$job->key] = $job;
    }

    #[Override]
    public function running(ResourceReference $holder): array
    {
        $running = array_filter($this->jobs, static fn (Job $job): bool => $job->isRunning() && $job->holder->equals($holder));
        usort($running, static fn (Job $a, Job $b): int => $a->readyAt <=> $b->readyAt);

        return $running;
    }
}

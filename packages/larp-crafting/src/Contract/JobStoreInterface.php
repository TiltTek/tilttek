<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Contract;

use Phil\Resource\ResourceReference;
use Tilttek\LarpCrafting\Exception\JobConflict;
use Tilttek\LarpCrafting\Job;

/**
 * Where the crafts of the characters live, one per key.
 */
interface JobStoreInterface
{
    /**
     * The craft stored under a key, or null.
     */
    public function find(string $key): ?Job;

    /**
     * Stores the craft over the version it came from, one less than its own: a new craft at version 1 when nothing is
     * stored under its key yet.
     *
     * @throws JobConflict when the stored version is another one
     */
    public function save(Job $job): void;

    /**
     * The crafts of a holder still under way, the earliest ready first.
     *
     * @return list<Job>
     */
    public function running(ResourceReference $holder): array;
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

use Tilttek\SessionScheduler\Exception\ScheduleConflict;

/**
 * A work kept whole or not at all.
 */
interface UnitOfWork
{
    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     *
     * @throws ScheduleConflict when another writer was in the way, and nothing was kept
     */
    public function run(callable $work): mixed;
}

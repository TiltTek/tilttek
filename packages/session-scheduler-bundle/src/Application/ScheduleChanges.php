<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\Exception\SchedulerException;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\Contract\UnitOfWork;

/**
 * Makes a change of the schedule whole or not at all: a postponement moves every session or none, and its events go once
 * all of them are kept. The change is made again when somebody else changed the same session meanwhile: two players who
 * answer at once are both heard.
 */
final readonly class ScheduleChanges
{
    private const int ATTEMPTS = 5;

    public function __construct(
        private SessionScheduler $scheduler,
        private UnitOfWork $unit,
        private DispatchedEvents $events,
    ) {
    }

    /**
     * @template T
     *
     * @param callable(SessionScheduler): T $change reads what it changes anew each time it is called
     *
     * @return T
     *
     * @throws ScheduleConflict   when the schedule changed under each attempt
     * @throws SchedulerException what the change was refused for
     */
    public function make(callable $change): mixed
    {
        for ($attempt = 1; true; ++$attempt) {
            try {
                return $this->events->after(fn (): mixed => $this->unit->run(fn (): mixed => $change($this->scheduler)));
            } catch (ScheduleConflict $conflict) {
                if (self::ATTEMPTS === $attempt) {
                    throw $conflict;
                }
            }
        }
    }
}

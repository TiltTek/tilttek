<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

use DateTimeImmutable;

/**
 * The reminders handed over, so that each goes once however often the task runs.
 */
interface ReminderLedger
{
    /**
     * The members already reminded of the session at that start.
     *
     * @return list<string>
     */
    public function reminded(string $session, DateTimeImmutable $startsAt): array;

    /**
     * Whether this call takes the reminder; false when another one has.
     */
    public function claim(string $session, string $member, DateTimeImmutable $startsAt): bool;

    /**
     * Gives back a reminder that did not go.
     */
    public function release(string $session, string $member, DateTimeImmutable $startsAt): void;

    /**
     * Forgets the reminders of the starts before a moment.
     */
    public function prune(DateTimeImmutable $before): void;

    public function forget(string $member): void;
}

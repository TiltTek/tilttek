<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler;

/**
 * A page of the reminders due in a window, the earliest due first, and where the next page starts: null when the
 * window has no more.
 */
final readonly class ReminderPage
{
    /**
     * @param list<Reminder> $reminders
     */
    public function __construct(public array $reminders, public ?ReminderCursor $next = null)
    {
    }
}

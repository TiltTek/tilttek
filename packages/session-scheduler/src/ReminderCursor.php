<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Internal\Identifier;

/**
 * Where a read of reminders goes on: after the session it stopped at, by start then by identifier. It stays valid as
 * sessions are added or moved, so that the scheduled task can keep it between calls.
 */
final readonly class ReminderCursor
{
    public DateTimeImmutable $startsAt;

    /**
     * @throws InvalidSchedule when the session is not an identifier
     */
    public function __construct(DateTimeInterface $startsAt, public string $session)
    {
        Identifier::check($session, 'a session');
        $this->startsAt = DateTimeImmutable::createFromInterface($startsAt);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use DateTimeImmutable;

/**
 * What a member is reminded of: a session that comes, in the time zone of its series.
 */
final readonly class SessionReminder
{
    /**
     * @param bool $runs whether the member runs the session, rather than plays in it
     */
    public function __construct(
        public string $member,
        public string $campaign,
        public string $series,
        public string $session,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public bool $runs,
    ) {
    }
}

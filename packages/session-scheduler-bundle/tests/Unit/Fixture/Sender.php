<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderSender;
use Tilttek\SessionSchedulerBundle\Application\SessionReminder;

/**
 * Keeps the reminders it is given, after what the test asks before each.
 */
final class Sender implements ReminderSender
{
    /** @var list<SessionReminder> */
    public array $sent = [];

    /** @var ?Closure(SessionReminder): void */
    public ?Closure $before = null;

    #[Override]
    public function send(SessionReminder $reminder): void
    {
        ($this->before ?? static function (): void {})($reminder);
        $this->sent[] = $reminder;
    }

    /**
     * The members reminded, then none are left.
     *
     * @return list<string>
     */
    public function members(): array
    {
        $members = array_map(static fn (SessionReminder $reminder): string => $reminder->member, $this->sent);
        $this->sent = [];
        sort($members);

        return $members;
    }
}

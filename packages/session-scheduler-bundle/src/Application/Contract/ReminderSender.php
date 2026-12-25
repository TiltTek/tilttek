<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

use Tilttek\SessionSchedulerBundle\Application\SessionReminder;

/**
 * Tells a member that a session comes: by mail, by a message, as the application does. It throws when the reminder did
 * not go, and is asked again at the next pass.
 */
interface ReminderSender
{
    public function send(SessionReminder $reminder): void;
}

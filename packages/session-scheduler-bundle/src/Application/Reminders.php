<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use DateInterval;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\SessionScheduler\Reminder;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderLedger;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderSender;

/**
 * Hands over the reminders due, each once per member and per start of a session.
 *
 * A pass reads the longest delay a series may set back from now, rather than what the previous pass left: a session moved,
 * a delay changed or a worker stopped for a day loses no reminder, as long as the session has not started. The ledger
 * keeps those already gone from going again.
 *
 * Each session is read again just before its reminder goes: a member absent meanwhile, or a session cancelled, gets none.
 */
final readonly class Reminders
{
    public function __construct(
        private SessionScheduler $scheduler,
        private ReminderLedger $ledger,
        private ReminderSender $sender,
        private ClockInterface $clock,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @return int the reminders handed over
     */
    public function sendDue(): int
    {
        $now = $this->clock->now();
        $after = $now->sub(new DateInterval(\sprintf('PT%dH', Series::MAX_REMINDER)));
        $sent = 0;
        $cursor = null;

        do {
            $page = $this->scheduler->reminders($after, $now, $cursor);

            foreach ($page->reminders as $reminder) {
                if ($reminder->startsAt > $now) {
                    $sent += $this->remind($reminder);
                }
            }

            $cursor = $page->next;
        } while ($cursor instanceof ReminderCursor);

        $this->ledger->prune($now);

        return $sent;
    }

    private function remind(Reminder $reminder): int
    {
        $sent = 0;

        foreach (array_diff($reminder->members, $this->ledger->reminded($reminder->session, $reminder->startsAt)) as $member) {
            $session = $this->scheduler->session($reminder->session);
            $read = new SeriesSession($session, $this->scheduler->series($session->series));

            if (SessionStatus::Planned !== $session->status || $session->startsAt->getTimestamp() !== $reminder->startsAt->getTimestamp()) {
                return $sent;
            }

            if ($read->takesPart($member) && true !== $read->reply($member)?->isAbsent() && $this->hand($read, $member)) {
                ++$sent;
            }
        }

        return $sent;
    }

    private function hand(SeriesSession $read, string $member): bool
    {
        $session = $read->session;

        if (!$this->ledger->claim($session->id, $member, $session->startsAt)) {
            return false;
        }

        try {
            $this->sender->send(new SessionReminder($member, $read->series->campaign, $read->series->id, $session->id, $session->startsAt, $session->endsAt(), $member === $read->gameMaster()));
        } catch (Throwable $throwable) {
            $this->ledger->release($session->id, $member, $session->startsAt);
            $this->logger?->error('A reminder of the session {session} did not go; the next pass tries again.', ['session' => $session->id, 'exception' => $throwable]);

            return false;
        }

        return true;
    }
}

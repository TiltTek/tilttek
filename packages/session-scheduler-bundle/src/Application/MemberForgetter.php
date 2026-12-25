<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleRefused;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\FeedStore;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderLedger;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;

/**
 * Takes a member out of the whole schedule. They leave the series they play in, and their replies go. A series they run
 * stays for its players, under a game master who is nobody, and its sessions to come are cancelled, so that the players
 * are told: hand the series over first to keep them.
 */
final readonly class MemberForgetter
{
    /** The game master of a series whose own was forgotten: an identifier no account has. */
    public const string NOBODY = 'forgotten-game-master';

    private const int BATCH = 50;

    public function __construct(
        private ScheduleChanges $changes,
        private SessionStore $store,
        private ScheduleCatalog $catalog,
        private ReminderLedger $ledger,
        private FeedStore $feeds,
    ) {
    }

    /**
     * @return int the series and the sessions that named the member
     *
     * @throws InvalidSchedule when the member is not an identifier
     */
    public function forget(string $member): int
    {
        if (self::NOBODY === $member) {
            return 0;
        }

        // The constructor checks the identifier, before anything is read.
        new SessionQuery($member);
        $forgotten = 0;
        $passed = 0;

        // Once left, a series or a session is out of the page. One a database found under another case of the identifier
        // would come back for ever: it names somebody else, and is stepped over.
        while ([] !== $page = $this->catalog->seriesOf($member, $passed, self::BATCH)) {
            foreach ($page as $series) {
                $this->changes->make(fn (SessionScheduler $scheduler): bool => $this->leaveSeries($scheduler, $series->id, $member)) ? ++$forgotten : ++$passed;
            }
        }

        $passed = 0;

        while ([] !== $page = $this->catalog->sessionsNaming($member, $passed, self::BATCH)) {
            foreach ($page as $session) {
                $this->changes->make(fn (SessionScheduler $scheduler): bool => $this->leaveSession($scheduler, $session->id, $member)) ? ++$forgotten : ++$passed;
            }
        }

        $this->ledger->forget($member);
        $this->feeds->remove($member);

        return $forgotten;
    }

    private function leaveSeries(SessionScheduler $scheduler, string $id, string $member): bool
    {
        $series = $scheduler->series($id);
        $runs = $member === $series->gameMaster;

        if (!$runs && !\in_array($member, $series->players, true)) {
            return false;
        }

        if ($runs) {
            $this->cancelComing($scheduler, $series);
        }

        $players = array_values(array_filter($series->players, static fn (string $player): bool => $member !== $player));
        $scheduler->changeSeries(new Series(
            $series->id,
            $series->campaign,
            $runs ? self::NOBODY : $series->gameMaster,
            $series->start,
            $series->rule,
            $players,
            $series->minutes,
            min($series->quorum, max(1, \count($players))),
            $series->notice,
            $series->reminder,
            $series->version,
        ), $series->gameMaster);

        return true;
    }

    private function cancelComing(SessionScheduler $scheduler, Series $series): void
    {
        $query = SessionQuery::ofSeries($series->id, null, null, SessionStatus::Planned);

        do {
            $last = null;

            foreach ($scheduler->sessions($query, self::BATCH) as $session) {
                $last = $session;

                try {
                    $scheduler->cancel($session->id, $series->gameMaster);
                } catch (ScheduleRefused) {
                    // It has started: it stays as it is.
                }
            }

            $query = $last instanceof Session ? $query->after($last->startsAt, $last->id) : $query;
        } while ($last instanceof Session);
    }

    private function leaveSession(SessionScheduler $scheduler, string $id, string $member): bool
    {
        $session = $scheduler->session($id);
        $given = $member === $session->gameMaster;

        if ($given) {
            try {
                // The session goes back to the series' game master, who is told.
                $session = $scheduler->substitute($id, null, $scheduler->series($session->series)->gameMaster);
            } catch (ScheduleRefused) {
                // It is over: nobody needs to know.
            }
        }

        $replies = $session->replies;
        unset($replies[$member]);

        if ($member !== $session->gameMaster && \count($replies) === \count($session->replies)) {
            return $given;
        }

        $this->store->save(new Session(
            $session->id,
            $session->series,
            $session->startsAt,
            $session->minutes,
            $session->occurrence,
            $session->offCalendar,
            $session->status,
            $member === $session->gameMaster ? null : $session->gameMaster,
            $replies,
            $session->version,
        ));

        return true;
    }
}

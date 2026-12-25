<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler\Contract;

use DateTimeInterface;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;

/**
 * Keeps the series and their sessions, each at a version.
 */
interface SessionStore
{
    /**
     * The series, or null when none has the identifier.
     */
    public function series(string $id): ?Series;

    /**
     * Keeps the series at the next version, and returns it. A series at version 0 is new; any other is kept only when
     * the store holds it at that version. The sessions its change touches are kept with it, as `saveAll()` keeps them:
     * the series and every session, or nothing.
     *
     * @param list<Session> $sessions
     *
     * @throws ScheduleConflict when the series or a session is new and the store has one of its identifier, or the
     *                          store holds it at another version; nothing is kept
     */
    public function saveSeries(Series $series, array $sessions = []): Series;

    /**
     * The session, or null when none has the identifier.
     */
    public function session(string $id): ?Session;

    /**
     * Keeps the session at the next version, and returns it, as `saveSeries()` does a series.
     *
     * @throws ScheduleConflict when the session is new and the store has one of its identifier, or the store holds it
     *                          at another version; nothing is kept
     */
    public function save(Session $session): Session;

    /**
     * Keeps every session at its next version, or none of them, and returns them in the order given: one transaction
     * in a database.
     *
     * @param list<Session> $sessions
     *
     * @return list<Session>
     *
     * @throws ScheduleConflict when a session is new and the store has one of its identifier, or the store holds it at
     *                          another version; nothing is kept
     */
    public function saveAll(array $sessions): array;

    /**
     * The sessions the query matches, the earliest first, then by identifier; at most the limit. A query going on after
     * a session reads only those after it in that order.
     *
     * @param int $limit 1 or more
     *
     * @return iterable<Session>
     *
     * @throws InvalidSchedule when the limit is below 1
     */
    public function sessions(SessionQuery $query, int $limit): iterable;

    /**
     * The planned sessions whose reminder is due after one moment through another, in every series that sets one — due
     * as `Series::reminderDue()` says —, the earliest start first, then by identifier; at most the limit. Given the
     * cursor of a previous read, only the sessions after it in that order. A store in a database joins each session to
     * its series, so that the sessions without a reminder due never take up the limit.
     *
     * @param int $limit 1 or more
     *
     * @return iterable<Session>
     *
     * @throws InvalidSchedule when the limit is below 1
     */
    public function toRemind(DateTimeInterface $after, DateTimeInterface $through, int $limit, ?ReminderCursor $cursor = null): iterable;

    /**
     * How many planned sessions starting after the moment the member said they are coming to, in every series, counting
     * only those the member still plays in or runs: a player removed from a series, or a game master who handed it
     * over, no longer has its sessions held against their cap. A substitute counts the sessions they run.
     */
    public function countComing(string $member, DateTimeInterface $after): int;
}

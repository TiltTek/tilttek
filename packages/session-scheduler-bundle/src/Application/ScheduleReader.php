<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use DateInterval;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\ScheduleNotFound;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;

/**
 * The schedule as a member may read it: a series exists for its game master and its players only, and a session for the
 * substitute who runs it too.
 */
final readonly class ScheduleReader
{
    private const int SAME_DAY = 100;

    public function __construct(
        private SessionStore $store,
        private ScheduleCatalog $catalog,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws ScheduleNotFound when there is none, or the member is not at its table: nothing tells the two apart
     */
    public function series(string $id, string $member): Series
    {
        $series = $this->store->series($id);

        return $series instanceof Series && $this->seats($series, $member) ? $series : throw ScheduleNotFound::series($id);
    }

    /**
     * The series, for its game master only.
     *
     * @throws ScheduleNotFound when there is none, or somebody else runs it
     */
    public function run(string $id, string $member): Series
    {
        $series = $this->store->series($id);

        return $series instanceof Series && $member === $series->gameMaster ? $series : throw ScheduleNotFound::series($id);
    }

    /**
     * @throws ScheduleNotFound when there is none, or the member has no part in it
     */
    public function session(string $id, string $member): SeriesSession
    {
        $session = $this->store->session($id);
        $series = $session instanceof Session ? $this->store->series($session->series) : null;

        if (!$session instanceof Session || !$series instanceof Series || (!$this->seats($series, $member) && $member !== $session->gameMaster)) {
            throw ScheduleNotFound::session($id);
        }

        return new SeriesSession($session, $series);
    }

    /**
     * The session, for the game master of its series only.
     *
     * @throws ScheduleNotFound when there is none, or somebody else runs its series
     */
    public function runSession(string $id, string $member): SeriesSession
    {
        $read = $this->session($id, $member);

        return $member === $read->series->gameMaster ? $read : throw ScheduleNotFound::session($id);
    }

    /**
     * The series the member runs or plays in, the latest created first.
     *
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Series>
     */
    public function seriesOf(string $member, int $offset, int $limit): array
    {
        return $this->catalog->seriesOf($member, $offset, $limit);
    }

    public function countSeriesOf(string $member): int
    {
        return $this->catalog->countSeriesOf($member);
    }

    /**
     * The planned sessions to come the member plays in or runs, the earliest first.
     *
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<SeriesSession>
     */
    public function coming(string $member, int $offset, int $limit): array
    {
        return $this->withSeries($this->catalog->sessionsOf($member, $this->clock->now(), null, $offset, $limit));
    }

    public function countComing(string $member): int
    {
        return $this->catalog->countSessionsOf($member, $this->clock->now(), null);
    }

    /**
     * The sessions a calendar of the member shows: a month back and a year ahead, without those they are absent from.
     *
     * @param int $limit 1 or more
     *
     * @return list<SeriesSession>
     */
    public function calendar(string $member, int $limit): array
    {
        $now = $this->clock->now();
        $sessions = $this->catalog->sessionsOf($member, $now->sub(new DateInterval('P31D')), $now->add(new DateInterval('P366D')), 0, $limit);

        return array_values(array_filter($this->withSeries($sessions), static fn (SeriesSession $read): bool => true !== $read->reply($member)?->isAbsent()));
    }

    /**
     * The sessions of a series to come, cancelled ones too, the earliest first.
     *
     * @param int $limit 1 or more
     *
     * @return list<SeriesSession>
     */
    public function comingIn(Series $series, int $limit): array
    {
        $coming = [];

        foreach ($this->store->sessions(SessionQuery::ofSeries($series->id, $this->clock->now()), $limit) as $session) {
            $coming[] = new SeriesSession($session, $series);
        }

        return $coming;
    }

    /**
     * The sessions of the same series that start on the same day, in its time zone, whatever became of them, the session
     * itself included.
     *
     * @return list<SeriesSession>
     */
    public function sameDay(SeriesSession $read): array
    {
        $midnight = $read->session->startsAt->setTime(0, 0);
        $sessions = [];

        foreach ($this->store->sessions(SessionQuery::ofSeries($read->series->id, $midnight, $midnight->modify('+1 day')), self::SAME_DAY) as $session) {
            $sessions[] = new SeriesSession($session, $read->series);
        }

        return $sessions;
    }

    /**
     * The sessions of a series already started, the latest first.
     *
     * @param int $limit 1 or more
     *
     * @return list<SeriesSession>
     */
    public function pastIn(Series $series, int $limit): array
    {
        return array_map(static fn (Session $session): SeriesSession => new SeriesSession($session, $series), $this->catalog->recent($series->id, $this->clock->now(), $limit));
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    private function seats(Series $series, string $member): bool
    {
        return $member === $series->gameMaster || \in_array($member, $series->players, true);
    }

    /**
     * @param list<Session> $sessions
     *
     * @return list<SeriesSession>
     */
    private function withSeries(array $sessions): array
    {
        $series = $this->catalog->seriesNamed(array_map(static fn (Session $session): string => $session->series, $sessions));
        $read = [];

        foreach ($sessions as $session) {
            if (isset($series[$session->series])) {
                $read[] = new SeriesSession($session, $series[$session->series]);
            }
        }

        return $read;
    }
}

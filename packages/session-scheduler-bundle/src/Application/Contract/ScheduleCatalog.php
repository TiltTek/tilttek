<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

use DateTimeImmutable;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;

/**
 * The series and the sessions of a member, which `SessionStore` does not read.
 */
interface ScheduleCatalog
{
    /**
     * The series the member runs or plays in, the latest created first.
     *
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Series>
     */
    public function seriesOf(string $member, int $offset, int $limit): array;

    public function countSeriesOf(string $member): int;

    /**
     * The series of these identifiers, all read at once, without those there are none of.
     *
     * @param list<string> $ids
     *
     * @return array<string, Series> by identifier
     */
    public function seriesNamed(array $ids): array;

    /**
     * The planned sessions the member plays in or runs that start in a window, both ends included, the earliest first. A
     * session given to a substitute is no longer one of the series' game master.
     *
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Session>
     */
    public function sessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through, int $offset, int $limit): array;

    public function countSessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through): int;

    /**
     * The sessions of a series that started before a moment, whatever became of them, the latest first.
     *
     * @param int $limit 1 or more
     *
     * @return list<Session>
     */
    public function recent(string $series, DateTimeImmutable $before, int $limit): array;

    /**
     * Every session that holds a reply of the member or was given to them to run, in the order they were kept.
     *
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Session>
     */
    public function sessionsNaming(string $member, int $offset, int $limit): array;
}

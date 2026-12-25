<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler\Tests\Unit\Fixture;

use ArrayIterator;
use DateTimeInterface;
use Override;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionScheduler\SessionStatus;

/**
 * A store that counts the series it reads, by identifier, records the limits of its reads of sessions, may give
 * sessions whose reminder is no longer due, and leaves the rest to another.
 */
final class CountingStore implements SessionStore
{
    /** @var array<string, int> */
    public array $seriesRead = [];

    /** @var list<int> */
    public array $limits = [];

    /** Gives every planned session as due, as if each series changed since the store read it. */
    public bool $stale = false;

    public function __construct(private readonly SessionStore $store)
    {
    }

    #[Override]
    public function series(string $id): ?Series
    {
        $this->seriesRead[$id] = ($this->seriesRead[$id] ?? 0) + 1;

        return $this->store->series($id);
    }

    #[Override]
    public function saveSeries(Series $series, array $sessions = []): Series
    {
        return $this->store->saveSeries($series, $sessions);
    }

    #[Override]
    public function session(string $id): ?Session
    {
        return $this->store->session($id);
    }

    #[Override]
    public function save(Session $session): Session
    {
        return $this->store->save($session);
    }

    #[Override]
    public function saveAll(array $sessions): array
    {
        return $this->store->saveAll($sessions);
    }

    #[Override]
    public function sessions(SessionQuery $query, int $limit): iterable
    {
        $this->limits[] = $limit;

        return new ArrayIterator([...$this->store->sessions($query, $limit)]);
    }

    #[Override]
    public function toRemind(DateTimeInterface $after, DateTimeInterface $through, int $limit, ?ReminderCursor $cursor = null): iterable
    {
        $this->limits[] = $limit;

        if ($this->stale) {
            return $this->store->sessions(new SessionQuery(null, null, null, SessionStatus::Planned, $cursor?->startsAt, $cursor?->session), $limit);
        }

        return $this->store->toRemind($after, $through, $limit, $cursor);
    }

    #[Override]
    public function countComing(string $member, DateTimeInterface $after): int
    {
        return $this->store->countComing($member, $after);
    }
}

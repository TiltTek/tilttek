<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler\Tests\Unit\Fixture;

use Closure;
use DateTimeInterface;
use Override;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;

/**
 * A store that runs another request once, right after the next read of a series, or of sessions: what a shared store
 * sees when two requests change the same series at once.
 */
final class Interleaved implements SessionStore
{
    private ?Closure $between = null;

    private ?Closure $betweenSessions = null;

    public function __construct(private readonly SessionStore $store)
    {
    }

    public function afterNextRead(Closure $between): void
    {
        $this->between = $between;
    }

    public function afterNextReadOfSessions(Closure $between): void
    {
        $this->betweenSessions = $between;
    }

    #[Override]
    public function series(string $id): ?Series
    {
        $read = $this->store->series($id);
        [$between, $this->between] = [$this->between, null];

        if ($between instanceof Closure) {
            $between();
        }

        return $read;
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
        $read = [...$this->store->sessions($query, $limit)];
        [$between, $this->betweenSessions] = [$this->betweenSessions, null];

        if ($between instanceof Closure) {
            $between();
        }

        return $read;
    }

    #[Override]
    public function toRemind(DateTimeInterface $after, DateTimeInterface $through, int $limit, ?ReminderCursor $cursor = null): iterable
    {
        return $this->store->toRemind($after, $through, $limit, $cursor);
    }

    #[Override]
    public function countComing(string $member, DateTimeInterface $after): int
    {
        return $this->store->countComing($member, $after);
    }
}

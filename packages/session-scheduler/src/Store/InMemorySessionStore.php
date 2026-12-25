<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler\Store;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionScheduler\SessionStatus;

/**
 * The series and sessions in memory, for tests: they last as long as the object.
 */
final class InMemorySessionStore implements SessionStore
{
    /** @var array<string, Series> by identifier */
    private array $series = [];

    /** @var array<string, Session> by identifier */
    private array $sessions = [];

    #[Override]
    public function series(string $id): ?Series
    {
        return $this->series[$id] ?? null;
    }

    #[Override]
    public function saveSeries(Series $series, array $sessions = []): Series
    {
        if ($series->version !== ($this->series[$series->id]->version ?? 0)) {
            throw ScheduleConflict::changed('The series '.$series->id);
        }

        $this->saveAll($sessions);

        return $this->series[$series->id] = $series->withVersion($series->version + 1);
    }

    #[Override]
    public function session(string $id): ?Session
    {
        return $this->sessions[$id] ?? null;
    }

    #[Override]
    public function save(Session $session): Session
    {
        return $this->saveAll([$session])[0];
    }

    #[Override]
    public function saveAll(array $sessions): array
    {
        $after = $this->sessions;
        $kept = [];

        foreach ($sessions as $session) {
            if ($session->version !== ($after[$session->id]->version ?? 0)) {
                throw ScheduleConflict::changed('The session '.$session->id);
            }

            $kept[] = $after[$session->id] = $session->withVersion($session->version + 1);
        }

        $this->sessions = $after;

        return $kept;
    }

    #[Override]
    public function sessions(SessionQuery $query, int $limit): iterable
    {
        if ($limit < 1) {
            throw InvalidSchedule::because('A store reads at least one session at once.');
        }

        $sessions = array_filter($this->sessions, $query->matches(...));
        usort($sessions, static fn (Session $one, Session $other): int => [$one->startsAt, $one->id] <=> [$other->startsAt, $other->id]);

        return \array_slice($sessions, 0, $limit);
    }

    #[Override]
    public function toRemind(DateTimeInterface $after, DateTimeInterface $through, int $limit, ?ReminderCursor $cursor = null): iterable
    {
        if ($limit < 1) {
            throw InvalidSchedule::because('A store reads at least one session at once.');
        }

        $sessions = array_filter($this->sessions, function (Session $session) use ($after, $through, $cursor): bool {
            $dueAt = SessionStatus::Planned === $session->status ? $this->series($session->series)?->reminderDue($session->startsAt) : null;

            return $dueAt instanceof DateTimeImmutable && $dueAt > $after && $dueAt <= $through
                && (!$cursor instanceof ReminderCursor || [$session->startsAt, $session->id] > [$cursor->startsAt, $cursor->session]);
        });
        usort($sessions, static fn (Session $one, Session $other): int => [$one->startsAt, $one->id] <=> [$other->startsAt, $other->id]);

        return \array_slice($sessions, 0, $limit);
    }

    #[Override]
    public function countComing(string $member, DateTimeInterface $after): int
    {
        return \count(array_filter(
            $this->sessions,
            fn (Session $session): bool => SessionStatus::Planned === $session->status && $session->startsAt > $after && Reply::Coming === $session->reply($member) && $this->takesPart($member, $session),
        ));
    }

    /**
     * Whether the member still plays in the session's series or runs the session.
     */
    private function takesPart(string $member, Session $session): bool
    {
        $series = $this->series[$session->series] ?? null;

        return $series instanceof Series && ($member === ($session->gameMaster ?? $series->gameMaster) || \in_array($member, $series->players, true));
    }
}

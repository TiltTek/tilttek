<?php

declare(strict_types=1);

namespace Tilttek\SessionScheduler;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Internal\Identifier;

/**
 * Which sessions to read: those of a series or of every series, starting from a moment through another, in a status,
 * and after the session a previous read stopped at. Both ends are included; a missing end leaves that side open.
 */
final readonly class SessionQuery
{
    public ?DateTimeImmutable $from;

    public ?DateTimeImmutable $through;

    /** The start of the session a previous read stopped at, null to read from the first. */
    public ?DateTimeImmutable $afterStart;

    /**
     * @param ?string $afterSession the session a previous read stopped at, given with its start: only the sessions
     *                              after it, by start then by identifier, are read
     *
     * @throws InvalidSchedule when the series or the session is not an identifier, the window ends before it starts, or
     *                         the session a read stopped at comes without its start or its start without it
     */
    public function __construct(
        public ?string $series = null,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $through = null,
        public ?SessionStatus $status = null,
        ?DateTimeInterface $afterStart = null,
        public ?string $afterSession = null,
    ) {
        if (null !== $series) {
            Identifier::check($series, 'a series');
        }

        if (null !== $afterSession) {
            Identifier::check($afterSession, 'a session');
        }

        if ((null === $afterSession) !== (!$afterStart instanceof DateTimeInterface)) {
            throw InvalidSchedule::because('A read goes on after a session given with its start.');
        }

        if ($from instanceof DateTimeInterface && $through instanceof DateTimeInterface && $through < $from) {
            throw InvalidSchedule::because('A window of sessions ends after it starts.');
        }

        $this->from = $from instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($from) : null;
        $this->through = $through instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($through) : null;
        $this->afterStart = $afterStart instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($afterStart) : null;
    }

    /**
     * @throws InvalidSchedule
     */
    public static function ofSeries(string $series, ?DateTimeInterface $from = null, ?DateTimeInterface $through = null, ?SessionStatus $status = null): self
    {
        return new self($series, $from, $through, $status);
    }

    /**
     * The sessions of every series starting in a window.
     *
     * @throws InvalidSchedule
     */
    public static function starting(DateTimeInterface $from, DateTimeInterface $through, ?SessionStatus $status = null): self
    {
        return new self(null, $from, $through, $status);
    }

    /**
     * The same query, going on after the session given: the next page of a read in order.
     *
     * @throws InvalidSchedule when the session is not an identifier
     */
    public function after(DateTimeInterface $startsAt, string $session): self
    {
        return new self($this->series, $this->from, $this->through, $this->status, $startsAt, $session);
    }

    /**
     * Whether the query reads the session: what a store's own query means.
     */
    public function matches(Session $session): bool
    {
        return (null === $this->series || $this->series === $session->series)
            && (!$this->status instanceof SessionStatus || $this->status === $session->status)
            && (!$this->from instanceof DateTimeImmutable || $session->startsAt >= $this->from)
            && (!$this->through instanceof DateTimeImmutable || $session->startsAt <= $this->through)
            && (null === $this->afterSession || [$session->startsAt, $session->id] > [$this->afterStart, $this->afterSession]);
    }
}

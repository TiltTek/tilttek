<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;

/**
 * A session with its series: who takes part in it, and what they answered.
 */
final readonly class SeriesSession
{
    public function __construct(
        public Session $session,
        public Series $series,
    ) {
    }

    /**
     * Who runs the session: the substitute, or the series' game master.
     */
    public function gameMaster(): string
    {
        return $this->session->gameMaster ?? $this->series->gameMaster;
    }

    /**
     * Who runs the session, then the players.
     *
     * @return list<string>
     */
    public function members(): array
    {
        return [$this->gameMaster(), ...$this->series->players];
    }

    public function takesPart(string $member): bool
    {
        return \in_array($member, $this->members(), true);
    }

    /**
     * The reply of a member who still takes part; that of one who left no longer counts.
     */
    public function reply(string $member): ?Reply
    {
        return $this->takesPart($member) ? $this->session->reply($member) : null;
    }

    /**
     * The players not absent.
     */
    public function present(): int
    {
        return \count(array_filter($this->series->players, fn (string $player): bool => true !== $this->session->reply($player)?->isAbsent()));
    }
}

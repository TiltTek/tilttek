<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use DateTimeImmutable;
use Tilttek\Travel\Exception\InvalidTravel;

/**
 * The stages of a journey the table has played, each with the real time it was played at.
 *
 * Fictional time is where the group stands in the world; real time is when the table got there. Three weeks on the
 * road may take one evening, and one dangerous day may take three sessions.
 */
final readonly class TravelLog
{
    /**
     * @param list<DateTimeImmutable> $playedAt the real time of each stage played, in order
     */
    private function __construct(public Journey $journey, private array $playedAt = [])
    {
    }

    public static function of(Journey $journey): self
    {
        return new self($journey);
    }

    /**
     * Plays the next stage.
     */
    public function played(DateTimeImmutable $at): self
    {
        if ($this->isOver()) {
            throw InvalidTravel::because('Every stage of the journey is already played.');
        }

        $last = $this->lastPlayedAt();

        if ($last instanceof DateTimeImmutable && $at < $last) {
            throw InvalidTravel::because('A stage is played at or after the stage before it, in real time.');
        }

        return new self($this->journey, [...$this->playedAt, $at]);
    }

    public function isOver(): bool
    {
        return \count($this->playedAt) === \count($this->journey->stages);
    }

    public function next(): ?Stage
    {
        return $this->journey->stages[\count($this->playedAt)] ?? null;
    }

    /**
     * @return list<Stage>
     */
    public function playedStages(): array
    {
        return \array_slice($this->journey->stages, 0, \count($this->playedAt));
    }

    public function playedAt(int $number): ?DateTimeImmutable
    {
        foreach ($this->playedStages() as $index => $stage) {
            if ($stage->number === $number) {
                return $this->playedAt[$index];
            }
        }

        return null;
    }

    /**
     * Where the group stands in the world's time: the end of the last stage played, or the departure.
     */
    public function fictionalNow(): int
    {
        $played = $this->playedStages();

        return [] === $played ? $this->journey->startsAt : $played[\count($played) - 1]->endsAt;
    }

    public function firstPlayedAt(): ?DateTimeImmutable
    {
        return $this->playedAt[0] ?? null;
    }

    public function lastPlayedAt(): ?DateTimeImmutable
    {
        return [] === $this->playedAt ? null : $this->playedAt[\count($this->playedAt) - 1];
    }

    /**
     * The real seconds between the first stage played and the last.
     */
    public function realSeconds(): int
    {
        if ([] === $this->playedAt) {
            return 0;
        }

        return $this->playedAt[\count($this->playedAt) - 1]->getTimestamp() - $this->playedAt[0]->getTimestamp();
    }
}

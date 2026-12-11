<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * A planned journey: its stages and what it needs to be planned again, stage for stage.
 *
 * The rules' identifier and version, the seed, the route, the transport, the pace and the starting state, the cell of
 * the hazard table included, are kept, so the application can store them and replay the same journey later.
 */
final readonly class Journey
{
    private const int MINUTES_PER_DAY = 1_440;

    /**
     * @param non-empty-list<Stage> $stages
     */
    public function __construct(
        public string $rulesId,
        public string $rulesVersion,
        public string $seed,
        public Route $route,
        public Transport $transport,
        public int $travellers,
        public int $startsAt,
        public int $startFatigue,
        public array $stages,
        public ?string $startCell = null,
    ) {
    }

    public function lastStage(): Stage
    {
        return $this->stages[\count($this->stages) - 1];
    }

    public function stage(int $number): ?Stage
    {
        foreach ($this->stages as $stage) {
            if ($stage->number === $number) {
                return $stage;
            }
        }

        return null;
    }

    public function endsAt(): int
    {
        return $this->lastStage()->endsAt;
    }

    /**
     * The fictional minutes from the departure to the arrival, rests, nights and delays included.
     */
    public function minutes(): int
    {
        return $this->lastStage()->endsAt - $this->startsAt;
    }

    /**
     * The midnights the journey crosses in the world: the days to move a calendar forward by, such as
     * tilttek/fantasy-calendar's `CurrentDate::advancedBy()`.
     */
    public function days(): int
    {
        return intdiv($this->lastStage()->endsAt, self::MINUTES_PER_DAY) - intdiv($this->startsAt, self::MINUTES_PER_DAY);
    }

    public function rations(): int
    {
        return array_sum(array_map(static fn (Stage $stage): int => $stage->rations, $this->stages));
    }

    public function fatigue(): int
    {
        return $this->lastStage()->fatigue;
    }

    /**
     * @return list<Stage> the stages chance struck
     */
    public function hazardous(): array
    {
        return array_values(array_filter($this->stages, static fn (Stage $stage): bool => $stage->hazard instanceof Hazard));
    }
}

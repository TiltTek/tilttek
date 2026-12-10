<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\Travel\Exception\ImpassableTerrain;
use Tilttek\Travel\Exception\InvalidTravel;

/**
 * Cuts a route into stages under a set of rules, and draws the hazards of each stage from a seed.
 *
 * Stages are always cut from the start of the route the planner is given: to plan the way back, or the rest of the
 * way from where the group really stands, give it `Route::reversed()` or `Route::from()`, or `continueFrom()`.
 *
 * Each stage draws from its own generator, seeded by the rules, their version, the seed and the stage's number: the
 * same inputs replay the same journey, and the hazard of a stage does not shift when an earlier stage changes.
 */
final readonly class Planner
{
    /** Close to three years of daily stages: a journey longer than this is a mistake in the rules or the route. */
    public const int MAX_STAGES = 1_000;

    public const int MAX_TRAVELLERS = 1_000;

    /** Far beyond any campaign, and far from an overflow when stages are added to it. */
    public const int MAX_MINUTE = 1_000_000_000_000_000;

    /** Sixty minutes an hour, times the hundred a percentage is out of. */
    private const int MINUTES_PER_HOUR_TIMES_PERCENT = 6_000;

    public function __construct(private TravelRules $rules)
    {
    }

    /**
     * @param int $travellers 1 to 1 000, who eat the rations
     * @param int $startsAt   the fictional minute of the departure, 0 to 10^15
     * @param int $fatigue    0 to 9, the group's fatigue at the departure
     *
     * @throws ImpassableTerrain when the transport cannot cross a terrain of the route
     * @throws InvalidTravel     when a number is out of its bounds, or the journey takes more than 1 000 stages
     */
    public function plan(Route $route, Transport $transport, Pace $pace, string $seed, int $travellers = 1, int $startsAt = 0, int $fatigue = 0): Journey
    {
        return $this->planFrom($route, $transport, $pace, $seed, $travellers, $startsAt, $fatigue, 1);
    }

    /**
     * The rest of a journey after one of its stages, planned again from where the group stands then: a new pace, a
     * new transport, or the same ones after the table played the stage differently. The stages keep counting from the
     * stage after, so the seed still gives each number its own draw; positions are metres along the rest of the route.
     *
     * @throws ImpassableTerrain when the transport cannot cross a terrain of the rest of the route
     * @throws InvalidTravel     when the journey has no such stage or arrives at it
     */
    public function continueFrom(Journey $journey, int $afterStage, Pace $pace, ?Transport $transport = null): Journey
    {
        $stage = $journey->stage($afterStage) ?? throw InvalidTravel::because(\sprintf('The journey has no stage %d.', $afterStage));

        if ($stage->arrives) {
            throw InvalidTravel::because(\sprintf('The journey arrives at stage %d: nothing is left to plan.', $afterStage));
        }

        return $this->planFrom(
            $journey->route->from($stage->to),
            $transport ?? $journey->transport,
            $pace,
            $journey->seed,
            $journey->travellers,
            $stage->endsAt,
            $stage->fatigue,
            $afterStage + 1,
        );
    }

    private function planFrom(Route $route, Transport $transport, Pace $pace, string $seed, int $travellers, int $startsAt, int $fatigue, int $firstStage): Journey
    {
        Guard::between($travellers, 1, self::MAX_TRAVELLERS, 'The travellers of a journey');
        Guard::between($startsAt, 0, self::MAX_MINUTE, 'The fictional minute of a departure');
        Guard::between($fatigue, 0, TravelRules::MAX_FATIGUE, 'The fatigue at a departure');

        $paceRule = $this->rules->pace($pace);
        $startFatigue = $fatigue;
        $stages = [];
        $position = 0;
        $number = $firstStage;
        $stageStart = $startsAt;

        do {
            if (self::MAX_STAGES === \count($stages)) {
                throw InvalidTravel::because(\sprintf('The journey takes more than %d stages: the route is too long or the transport too slow.', self::MAX_STAGES));
            }

            $hazard = $this->draw($seed, $number, $paceRule, $route->terrainAt($position));
            $delay = min($hazard->delayMinutes ?? 0, $this->rules->travelMinutes);
            $speed = $transport->metresPerHour * $paceRule->speedPercent * (100 - $fatigue * $this->rules->fatiguePenalty);
            [$to, $moving] = $this->move($route, $transport, $position, $this->rules->travelMinutes - $delay, $speed);
            $arrives = $to === $route->metres;
            $fatigue = max(0, min(TravelRules::MAX_FATIGUE, $fatigue + $paceRule->fatigue + ($hazard->fatigue ?? 0)));

            $stages[] = new Stage(
                $number,
                $pace,
                $position,
                $to,
                $stageStart,
                $stageStart + ($arrives ? $delay + $moving : $this->rules->stageMinutes),
                $moving,
                $delay,
                $hazard,
                $fatigue,
                $travellers * $this->rules->rationsPerTraveller + ($hazard->rations ?? 0),
                $arrives,
            );

            $position = $to;
            $stageStart += $this->rules->stageMinutes;
            ++$number;
        } while (!$arrives);

        return new Journey($this->rules->id, $this->rules->version, $seed, $route, $transport, $travellers, $startsAt, $startFatigue, $stages);
    }

    private function draw(string $seed, int $number, PaceRule $pace, string $terrain): ?Hazard
    {
        $random = new Randomizer(new Xoshiro256StarStar(hash('sha256', implode("\0", [$this->rules->id, $this->rules->version, $seed, $number]), true)));

        if ($random->getInt(1, 100) > $this->rules->hazardChance + $pace->hazardChance) {
            return null;
        }

        $hazards = $this->rules->hazardsOn($terrain);

        if ([] === $hazards) {
            return null;
        }

        $roll = $random->getInt(1, array_sum(array_map(static fn (Hazard $hazard): int => $hazard->weight, $hazards)));

        foreach ($hazards as $hazard) {
            $roll -= $hazard->weight;

            if ($roll <= 0) {
                return $hazard;
            }
        }

        return null;
    }

    /**
     * Moves along the route for a number of minutes, slowed by each terrain's cost; integer arithmetic only, so the
     * same journey cuts at the same metre on every machine.
     *
     * @param int $speed metres per hour times the percent of the pace times the percent left by fatigue
     *
     * @return array{int, int} the position reached and the minutes spent moving
     */
    private function move(Route $route, Transport $transport, int $position, int $minutes, int $speed): array
    {
        $moving = 0;
        $legEnd = 0;

        foreach ($route->legs as $leg) {
            $legEnd += $leg->metres;

            if ($position >= $legEnd) {
                continue;
            }

            $cost = $transport->costOf($leg->terrain);
            $needed = intdiv(($legEnd - $position) * self::MINUTES_PER_HOUR_TIMES_PERCENT * $cost + $speed - 1, $speed);

            if ($needed <= $minutes) {
                $position = $legEnd;
                $minutes -= $needed;
                $moving += $needed;

                continue;
            }

            $position += intdiv($minutes * $speed, self::MINUTES_PER_HOUR_TIMES_PERCENT * $cost);
            $moving += $minutes;

            break;
        }

        return [$position, $moving];
    }
}

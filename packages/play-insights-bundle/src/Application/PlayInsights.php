<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application;

use DateInterval;
use DateTimeZone;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Application\View\DayCount;
use Tilttek\PlayInsightsBundle\Application\View\LevelDropOff;
use Tilttek\PlayInsightsBundle\Application\View\StepCompletion;
use Tilttek\PlayInsightsBundle\Domain\StepOutcome;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;

/**
 * The aggregates over a period of phil/reporting-bundle: the days it covers, counted in the configured time zone, from
 * the day of its start to the day of its last second.
 */
final readonly class PlayInsights
{
    public function __construct(
        private TallyStore $store,
        private DateTimeZone $timeZone,
    ) {
    }

    /**
     * @return list<StepCompletion> by quest, then step
     */
    public function stepCompletion(Period $period): array
    {
        $steps = [];

        foreach ($this->tallies(TallyKind::QuestStep, $period) as $tally) {
            $id = $tally->key->name."\n".$tally->key->part;
            $step = $steps[$id] ?? new StepCompletion($tally->key->name, $tally->key->part);
            $steps[$id] = $step->counted($tally->key->outcome ?? StepOutcome::Started, $tally->count);
        }

        ksort($steps, \SORT_STRING);

        return array_values($steps);
    }

    /**
     * @return list<DayCount> by day, then badge, as the store reads them
     */
    public function badgesByDay(Period $period): array
    {
        return array_map(static fn (Tally $tally): DayCount => new DayCount($tally->day, $tally->key->name, $tally->count), $this->tallies(TallyKind::Badge, $period));
    }

    /**
     * @return array<string, int> the dice rolled by type, the most rolled first, then by type
     */
    public function diceRolled(Period $period): array
    {
        $dice = [];

        foreach ($this->tallies(TallyKind::Die, $period) as $tally) {
            $dice[$tally->key->name] = ($dice[$tally->key->name] ?? 0) + $tally->count;
        }

        uksort($dice, static fn (int|string $a, int|string $b): int => [$dice[$b], $a] <=> [$dice[$a], $b]);

        return $dice;
    }

    /**
     * @return list<LevelDropOff> by track, then level
     */
    public function levelDropOff(Period $period): array
    {
        /** @var array<string, array<int, int>> $reached */
        $reached = [];

        foreach ($this->tallies(TallyKind::Level, $period) as $tally) {
            $level = (int) $tally->key->part;
            $reached[$tally->key->name][$level] = ($reached[$tally->key->name][$level] ?? 0) + $tally->count;
        }

        ksort($reached, \SORT_STRING);
        $dropOff = [];

        foreach ($reached as $track => $levels) {
            ksort($levels);

            foreach ($levels as $level => $count) {
                $dropOff[] = new LevelDropOff($track, $level, $count, max(0, $count - ($levels[$level + 1] ?? 0)));
            }
        }

        return $dropOff;
    }

    /**
     * The days of the period, written `Y-m-d`, first to last.
     *
     * @return list<string>
     */
    public function days(Period $period): array
    {
        $day = $period->start->setTimezone($this->timeZone);
        $last = $this->lastDay($period);
        $days = [];

        while (($written = $day->format('Y-m-d')) <= $last) {
            $days[] = $written;
            $day = $day->modify('+1 day');
        }

        return $days;
    }

    /**
     * @return list<Tally>
     */
    private function tallies(TallyKind $kind, Period $period): array
    {
        return $this->store->between($kind, $period->start->setTimezone($this->timeZone)->format('Y-m-d'), $this->lastDay($period));
    }

    private function lastDay(Period $period): string
    {
        return $period->end->sub(new DateInterval('PT1S'))->setTimezone($this->timeZone)->format('Y-m-d');
    }
}

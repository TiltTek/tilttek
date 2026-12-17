<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Reporting;

use Override;
use Phil\ReportingBundle\Application\Contract\SeriesSource;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use Phil\ReportingBundle\Domain\ValueObject\Series;
use Phil\ReportingBundle\Domain\ValueObject\SeriesSet;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\View\StepCompletion;

/**
 * Each quest step, labelled `quest › step`, with its starts, successes and failures over the period. Past the 500
 * labels a chart holds, the steps started most are kept, still in the order of their quest and step.
 */
final readonly class QuestStepsSeries implements SeriesSource
{
    public function __construct(
        private PlayInsights $insights,
    ) {
    }

    #[Override]
    public static function key(): string
    {
        return 'tilttek_play_insights.quest_steps';
    }

    #[Override]
    public function title(): string
    {
        return 'Quest steps';
    }

    #[Override]
    public function series(Period $period): SeriesSet
    {
        $steps = $this->insights->stepCompletion($period);
        $started = array_map(static fn (StepCompletion $step): int => $step->started, $steps);
        // A stable sort: among steps started as often, the first in quest and step order stay.
        arsort($started);
        // array_intersect_key() keeps the order of the steps, not the one of the counts.
        $steps = array_values(array_intersect_key($steps, \array_slice($started, 0, SeriesSet::MAX_LABELS, true)));

        return new SeriesSet(
            array_map(static fn (StepCompletion $step): string => $step->quest.' › '.$step->step, $steps),
            [
                new Series('Started', array_map(static fn (StepCompletion $step): float => $step->started, $steps)),
                new Series('Succeeded', array_map(static fn (StepCompletion $step): float => $step->succeeded, $steps)),
                new Series('Failed', array_map(static fn (StepCompletion $step): float => $step->failed, $steps)),
            ],
        );
    }
}

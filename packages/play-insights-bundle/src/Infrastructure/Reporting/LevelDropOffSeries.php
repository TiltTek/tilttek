<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Reporting;

use Override;
use Phil\ReportingBundle\Application\Contract\SeriesSource;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use Phil\ReportingBundle\Domain\ValueObject\Series;
use Phil\ReportingBundle\Domain\ValueObject\SeriesSet;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\View\LevelDropOff;

/**
 * Each level of each track, labelled `track · level`, with how many reached it over the period and how many went no
 * further. The first 500 levels are kept, by track and level.
 */
final readonly class LevelDropOffSeries implements SeriesSource
{
    public function __construct(
        private PlayInsights $insights,
    ) {
    }

    #[Override]
    public static function key(): string
    {
        return 'tilttek_play_insights.level_drop_off';
    }

    #[Override]
    public function title(): string
    {
        return 'Drop-off by level';
    }

    #[Override]
    public function series(Period $period): SeriesSet
    {
        $levels = \array_slice($this->insights->levelDropOff($period), 0, SeriesSet::MAX_LABELS);

        return new SeriesSet(
            array_map(static fn (LevelDropOff $level): string => $level->track.' · '.$level->level, $levels),
            [
                new Series('Reached', array_map(static fn (LevelDropOff $level): float => $level->reached, $levels)),
                new Series('Went no further', array_map(static fn (LevelDropOff $level): float => $level->stopped, $levels)),
            ],
        );
    }
}

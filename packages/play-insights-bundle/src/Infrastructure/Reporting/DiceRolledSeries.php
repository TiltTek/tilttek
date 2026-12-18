<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Reporting;

use Override;
use Phil\ReportingBundle\Application\Contract\SeriesSource;
use Phil\ReportingBundle\Domain\ValueObject\Period;
use Phil\ReportingBundle\Domain\ValueObject\Series;
use Phil\ReportingBundle\Domain\ValueObject\SeriesSet;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;

/**
 * The dice rolled over the period by type of die, the most rolled first; the first 500 types are kept.
 */
final readonly class DiceRolledSeries implements SeriesSource
{
    public function __construct(
        private PlayInsights $insights,
    ) {
    }

    #[Override]
    public static function key(): string
    {
        return 'tilttek_play_insights.dice_rolled';
    }

    #[Override]
    public function title(): string
    {
        return 'Dice rolled by type';
    }

    #[Override]
    public function series(Period $period): SeriesSet
    {
        $dice = \array_slice($this->insights->diceRolled($period), 0, SeriesSet::MAX_LABELS, true);

        return new SeriesSet(array_map(strval(...), array_keys($dice)), [new Series('Dice', array_map(floatval(...), array_values($dice)))]);
    }
}

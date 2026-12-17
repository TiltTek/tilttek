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
 * The badges unlocked on each day of the period, one series per badge, a day without one at zero. Past the 24 series a
 * chart holds, the 23 badges unlocked most keep their own and the others are summed in "Other badges".
 */
final readonly class BadgesByDaySeries implements SeriesSource
{
    public const string OTHERS = 'Other badges';

    public function __construct(
        private PlayInsights $insights,
    ) {
    }

    #[Override]
    public static function key(): string
    {
        return 'tilttek_play_insights.badges_by_day';
    }

    #[Override]
    public function title(): string
    {
        return 'Badges unlocked by day';
    }

    #[Override]
    public function series(Period $period): SeriesSet
    {
        $days = $this->insights->days($period);
        /** @var array<array-key, array<string, int>> $badges the counts by badge — a key of digits turns into an integer —, then day */
        $badges = [];

        foreach ($this->insights->badgesByDay($period) as $count) {
            $badges[$count->name][$count->day] = $count->count;
        }

        uksort($badges, static fn (int|string $a, int|string $b): int => [array_sum($badges[$b]), $a] <=> [array_sum($badges[$a]), $b]);

        if (\count($badges) > SeriesSet::MAX_SERIES) {
            $others = [];

            foreach (\array_slice($badges, SeriesSet::MAX_SERIES - 1, null, true) as $counts) {
                foreach ($counts as $day => $count) {
                    $others[$day] = ($others[$day] ?? 0) + $count;
                }
            }

            $badges = \array_slice($badges, 0, SeriesSet::MAX_SERIES - 1, true) + [self::OTHERS => $others];
        }

        return new SeriesSet($days, array_map(
            static fn (int|string $badge): Series => new Series((string) $badge, array_map(static fn (string $day): float => $badges[$badge][$day] ?? 0, $days)),
            array_keys($badges),
        ));
    }
}

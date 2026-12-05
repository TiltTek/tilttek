<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

/**
 * How precisely a world date is known: to the day, the month, the year, the decade or the century.
 */
enum Precision: string
{
    case Day = 'day';
    case Month = 'month';
    case Year = 'year';
    case Decade = 'decade';
    case Century = 'century';
}

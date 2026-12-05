<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\FantasyCalendar\Day;

/**
 * Where an entry is drawn on a frieze: its row, from 0, and the days it covers within the window. Its edges say when
 * it goes on beyond the window, and when its start or its end is blurred — approximate, uncertain, known only to the
 * month or coarser, or unknown — so that a template draws a cut edge or a faded one.
 */
final readonly class Placement
{
    public function __construct(
        public Entry $entry,
        public int $row,
        public Day $first,
        public Day $last,
        public bool $continuesBefore,
        public bool $continuesAfter,
        public bool $blurredStart,
        public bool $blurredEnd,
    ) {
    }
}

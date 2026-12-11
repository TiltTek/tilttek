<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * One stage of a planned journey, a day's march under the usual rules.
 *
 * What the group chose (its pace) and what chance brought (the hazard) are kept apart, so the table can tell one from
 * the other. Positions are metres along the journey's route; times are fictional minutes in the world, counted from
 * a midnight the application chooses. Under a hazard table, `cell` is the cell the marker landed on this stage.
 */
final readonly class Stage
{
    public int $metres;

    public function __construct(
        public int $number,
        public Pace $pace,
        public int $from,
        public int $to,
        public int $startsAt,
        public int $endsAt,
        public int $travelMinutes,
        public int $delayMinutes,
        public ?Hazard $hazard,
        public int $fatigue,
        public int $rations,
        public bool $arrives,
        public ?string $cell = null,
    ) {
        $this->metres = $to - $from;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Travel\Sea;

/**
 * A crossing of a causeway and the return before the sea covers it, in fictional minutes.
 */
final readonly class CausewayVisit
{
    public int $reachesAt;

    /** The last minute to start back and be across when the causeway closes. */
    public int $leaveBy;

    /** The minutes to spend on the other side. */
    public int $minutesThere;

    /**
     * @param int $opensAt     when the causeway clears; before minute 0 when the tide was already going out then
     * @param int $lowTideAt   the low tide of this opening
     * @param int $closesAt    when the sea covers the causeway
     * @param int $departsAt   when the group starts across
     * @param int $outMinutes  the minutes to cross
     * @param int $backMinutes the minutes to cross back
     */
    public function __construct(
        public int $opensAt,
        public int $lowTideAt,
        public int $closesAt,
        public int $departsAt,
        int $outMinutes,
        int $backMinutes,
    ) {
        $this->reachesAt = $departsAt + $outMinutes;
        $this->leaveBy = $closesAt - $backMinutes;
        $this->minutesThere = $this->leaveBy - $this->reachesAt;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

/**
 * What one game master has given in their reports, so that the group keeps its rewards even.
 */
final readonly class GameMasterRewards
{
    /**
     * @param int $outings    the reports they wrote
     * @param int $characters the outcomes in those reports: a character that came back twice counts twice
     * @param int $gold       the gold won, without what the characters spent or lost
     * @param int $levels     the levels gained
     */
    public function __construct(
        public string $member,
        public bool $active,
        public int $outings,
        public int $characters,
        public int $gold,
        public int $levels,
    ) {
    }

    /** The mean by outcome, the figure to compare: the totals grow with the outings run. 0 before the first report. */
    public function goldPerCharacter(): float
    {
        return $this->gold / max(1, $this->characters);
    }

    /** The mean by outcome, on the same terms. */
    public function levelsPerCharacter(): float
    {
        return $this->levels / max(1, $this->characters);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Phil\ReadingProgress\Progress;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * What the whole book counts for one reading, taken when the reading starts and kept with its progress: a page count
 * corrected, a document edited or a measure changed while the book is being read would otherwise count the same pages
 * twice, or never.
 */
final readonly class ReadingTotal
{
    public function __construct(
        public ReadingUnit $unit,
        public int $amount,
    ) {
        if ($amount < 0) {
            throw InvalidReadingQuest::because(\sprintf('A book counts an amount from 0; %d is not.', $amount));
        }
    }

    /**
     * The amount reached at a progress: the whole book once it is complete, even below 100 %, otherwise the share of the
     * furthest percent, rounded down.
     */
    public function reached(Progress $progress): int
    {
        return $progress->isCompleted() ? $this->amount : intdiv($this->amount * $progress->furthestPercent, 100);
    }
}

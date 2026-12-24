<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Phil\ReadingProgress\ProgressUpdate;
use Tilttek\Activity\Appended;

/**
 * What `ReadingRecorder::record()` did: the progress update to store and whose events to dispatch, the total of the
 * reading to store with it, the entries the journal holds for the step, and the amount it newly counted.
 */
final readonly class ReadingUpdate
{
    /**
     * @param list<Appended> $appended in the order started, read, finished; an entry already in the journal comes back
     *                                 with `new` false
     */
    public function __construct(
        public ProgressUpdate $update,
        public ReadingTotal $total,
        public array $appended = [],
        public int $gained = 0,
    ) {
    }
}

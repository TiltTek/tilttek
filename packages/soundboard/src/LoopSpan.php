<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * The part of a recording that repeats, in milliseconds from its start, so that a player schedules each turn of a loop
 * itself instead of waiting for the file to end: it leaves out the silence an encoder adds at both ends, and may cover
 * the seam with a crossfade.
 */
final readonly class LoopSpan
{
    /** A day, the longest stretch an ambience is planned for. */
    public const int MAX_END = 86_400_000;

    /** From the start of a turn to the start of the next, in milliseconds: turn n starts at n times this. */
    public int $period;

    /** How long the end of a turn and the start of the next are heard together. */
    public int $overlap;

    /**
     * @throws InvalidSound when the span is empty, starts before the recording or ends after a day
     */
    public function __construct(
        public int $start,
        public int $end,
        public Crossfade $seam = new Crossfade(),
    ) {
        if ($start < 0 || $end <= $start || $end > self::MAX_END) {
            throw InvalidSound::because(\sprintf('A loop repeats from 0 milliseconds or later to a later end, %d at most; not from %d to %d.', self::MAX_END, $start, $end));
        }

        $length = $end - $start;
        $this->overlap = $seam->overlap($length, $length);
        $this->period = $length - $this->overlap;
    }
}

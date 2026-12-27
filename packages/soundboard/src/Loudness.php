<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * How loud a whole recording is heard, in LUFS, as the application measured it: -70.0, the silence of the measure, to
 * 0.0, the loudest.
 */
final readonly class Loudness
{
    public const float SILENCE = -70.0;

    /** What the EBU R 128 recommendation asks of a programme. */
    public const float BROADCAST = -23.0;

    /**
     * @throws InvalidSound when it is not between -70 and 0
     */
    public function __construct(public float $lufs)
    {
        if (!($lufs >= self::SILENCE) || !($lufs <= 0.0)) {
            throw InvalidSound::because(\sprintf('A loudness is -70 to 0 LUFS, not %s.', is_nan($lufs) ? 'NaN' : $lufs));
        }
    }

    /**
     * The volume that brings this recording down to a target, rounded down; full when it is not above it, since a volume
     * never goes over the recording.
     */
    public function volumeFor(self $target): Volume
    {
        return new Volume((int) (Volume::FULL * min(1.0, 10.0 ** (($target->lufs - $this->lufs) / 20.0))));
    }
}

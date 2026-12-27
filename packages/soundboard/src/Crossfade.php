<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * How long a sound that ends and the one that follows it are heard together, the first going down while the other comes
 * up: between two tracks of a playlist, or between the end of a loop and its own beginning.
 *
 * The two gains keep the power of the sound even, so that the middle of the crossfade is not heard as a dip.
 */
final readonly class Crossfade
{
    /**
     * @throws InvalidSound when it is not 0, for a clean cut, to 30 000 milliseconds
     */
    public function __construct(public int $milliseconds = 0)
    {
        if ($milliseconds < 0 || $milliseconds > Track::MAX_FADE) {
            throw InvalidSound::because(\sprintf('A crossfade lasts 0 to %d milliseconds, not %d.', Track::MAX_FADE, $milliseconds));
        }
    }

    /**
     * How long the two sounds overlap, given how long each lasts in milliseconds: at most half of the shorter one, so
     * that a short sound is never faded in and out at once.
     *
     * @throws InvalidSound when a sound lasts less than a millisecond
     */
    public function overlap(int $ending, int $starting): int
    {
        foreach ([$ending, $starting] as $duration) {
            if ($duration < 1) {
                throw InvalidSound::because(\sprintf('A sound to crossfade lasts 1 millisecond or more, not %d.', $duration));
            }
        }

        return min($this->milliseconds, intdiv(min($ending, $starting), 2));
    }

    /**
     * The gain of the sound that starts, 0.0 to 1.0, at a share of the overlap from 0.0 to 1.0.
     */
    public static function in(float $share): float
    {
        return sin(self::within($share) * \M_PI_2);
    }

    /**
     * The gain of the sound that ends, at the same share of the overlap.
     */
    public static function out(float $share): float
    {
        return self::in(1.0 - self::within($share));
    }

    private static function within(float $share): float
    {
        if (is_nan($share)) {
            throw InvalidSound::because('A share of a crossfade is a number from 0 to 1.');
        }

        return max(0.0, min(1.0, $share));
    }
}

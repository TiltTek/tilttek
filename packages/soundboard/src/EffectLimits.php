<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * How long and how heavy a short sound of a board may be. The defaults are Discord's soundboard: 5.2 seconds and
 * 512 KiB, short enough that a sound interrupts the table without taking it over.
 */
final readonly class EffectLimits
{
    public const int DEFAULT_MILLISECONDS = 5_200;

    public const int DEFAULT_BYTES = 524_288;

    /**
     * @throws InvalidSound when a limit is below 1
     */
    public function __construct(
        public int $milliseconds = self::DEFAULT_MILLISECONDS,
        public int $bytes = self::DEFAULT_BYTES,
    ) {
        if ($milliseconds < 1 || $bytes < 1) {
            throw InvalidSound::because(\sprintf('The limits of a sound are at least 1 millisecond and 1 byte, not %d and %d.', $milliseconds, $bytes));
        }
    }

    /**
     * @throws InvalidSound when the sound lasts or weighs more than the limits
     */
    public function check(Effect $effect): void
    {
        if ($effect->milliseconds > $this->milliseconds) {
            throw InvalidSound::because(\sprintf('The sound %s lasts %d milliseconds, more than the %d allowed.', InvalidSound::quote($effect->key), $effect->milliseconds, $this->milliseconds));
        }
        if ($effect->bytes > $this->bytes) {
            throw InvalidSound::because(\sprintf('The sound %s weighs %d bytes, more than the %d allowed.', InvalidSound::quote($effect->key), $effect->bytes, $this->bytes));
        }
    }
}

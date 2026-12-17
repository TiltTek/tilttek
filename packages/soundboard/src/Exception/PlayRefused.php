<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Exception;

use RuntimeException;

/**
 * A player asked to play a sound of a board that does not let them.
 */
final class PlayRefused extends RuntimeException implements SoundboardExceptionInterface
{
    public static function for(string $player, string $key): self
    {
        return new self(\sprintf('The board does not let %s play %s.', InvalidSound::quote($player), InvalidSound::quote($key)));
    }
}

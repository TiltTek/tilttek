<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Domain\Exception;

use Phil\Ddd\Exception\DomainError;
use RuntimeException;
use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A listener asked the remote control for what the table's soundboard keeps from them: a short sound the board does
 * not let them play, or what only the game master starts and stops.
 */
final class RemoteRefused extends RuntimeException implements DomainError
{
    public static function notAtTable(): self
    {
        return new self('The table does not let the current viewer listen.');
    }

    public static function effect(string $player, string $key): self
    {
        return new self(\sprintf('The board does not let %s play %s.', InvalidSound::quote($player), InvalidSound::quote($key)));
    }

    public static function gameMasterOnly(string $player): self
    {
        return new self(\sprintf('Only the game master starts and stops the music and the ambiences, not %s.', InvalidSound::quote($player)));
    }
}

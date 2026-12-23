<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Domain\Exception;

use OutOfBoundsException;
use Phil\Ddd\Exception\DomainError;
use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * The remote control asked for a sound, an ambience, a playlist or a track the table's soundboard does not hold.
 */
final class UnknownSound extends OutOfBoundsException implements DomainError
{
    public static function table(string $table): self
    {
        return new self(\sprintf('The table %s has no soundboard.', InvalidSound::quote($table)));
    }

    public static function named(string $what, string $key): self
    {
        return new self(\sprintf('The soundboard holds no %s %s.', $what, InvalidSound::quote($key)));
    }
}

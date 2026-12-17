<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: a sound, a volume, a layer, an ambience, a playlist or a board out of its shape or its
 * bounds, or a sound the board does not hold.
 */
final class InvalidSound extends InvalidArgumentException implements SoundboardExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A text given by the caller, quoted and cut to 40 bytes, for a message.
     */
    public static function quote(string $value): string
    {
        $short = \strlen($value) > 40 ? substr($value, 0, 40).'…' : $value;

        return (string) json_encode($short, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE);
    }
}

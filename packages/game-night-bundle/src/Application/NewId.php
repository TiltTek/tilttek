<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

/**
 * Identifiers drawn at random, of the shape the library takes: the address of a night tells nothing of it, nor how many
 * there are.
 *
 * @internal
 */
final class NewId
{
    private function __construct()
    {
    }

    /**
     * What a form keeps of the identifier of what it will add.
     */
    public static function key(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    /**
     * The identifier of the night of the key a form gives back, or a new one when it is not a key.
     */
    public static function night(?string $key): string
    {
        return 'night-'.self::checked($key);
    }

    /**
     * The same for a table.
     */
    public static function table(?string $key): string
    {
        return 'table-'.self::checked($key);
    }

    /**
     * The same for a game played.
     */
    public static function play(?string $key): string
    {
        return 'play-'.self::checked($key);
    }

    private static function checked(?string $key): string
    {
        return null !== $key && 1 === preg_match('/^[0-9a-f]{32}$/D', $key) ? $key : self::key();
    }
}

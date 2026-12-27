<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

/**
 * Identifiers drawn at random, of the shape the library takes: the address of a play tells nothing of it, nor how many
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
     * What a form keeps of the identifier of the play it will log.
     */
    public static function key(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    /**
     * The identifier of the key a form gives back, or a new one when it is not a key.
     */
    public static function play(?string $key): string
    {
        return 'play-'.(1 === preg_match('/^[0-9a-f]{32}$/D', $key ?? '') ? $key : self::key());
    }
}

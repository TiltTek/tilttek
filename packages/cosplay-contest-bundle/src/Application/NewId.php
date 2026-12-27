<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

/**
 * Identifiers drawn at random, of the shape the library takes: the address of an entry tells nothing of it.
 *
 * @internal
 */
final class NewId
{
    private function __construct()
    {
    }

    /**
     * What a form keeps of the identifier it will use, so that a form sent twice makes one entry.
     */
    public static function key(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    /**
     * The identifier of the key a form gives back, or a new one when it is not a key.
     */
    public static function of(string $prefix, ?string $key): string
    {
        return $prefix.'-'.(1 === preg_match('/^[0-9a-f]{32}$/D', $key ?? '') ? $key : self::key());
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

/**
 * Identifiers of series drawn at random, of the shape the library takes: the address of a series tells nothing of it.
 *
 * @internal
 */
final class NewId
{
    private function __construct()
    {
    }

    /**
     * What a form keeps of the identifier of the series it will create.
     */
    public static function key(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    /**
     * The identifier of the series of the key a form gives back, or a new one when it is not a key.
     */
    public static function series(?string $key): string
    {
        return 'series-'.(null !== $key && 1 === preg_match('/^[0-9a-f]{32}$/D', $key) ? $key : self::key());
    }
}

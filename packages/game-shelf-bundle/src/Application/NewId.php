<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

/**
 * The identifiers of the copies entered by hand, drawn at random. An imported copy has that of its game: the prefix and
 * the draw keep the two apart, so that an import never takes the copy of one game for that of another.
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
     * The identifier of the copy of the key a form gives back, or a new one when it is not a key.
     */
    public static function copy(?string $key): string
    {
        return 'copy-'.(null !== $key && 1 === preg_match('/^[0-9a-f]{32}$/D', $key) ? $key : self::key());
    }
}

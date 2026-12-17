<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * The checks of the codes and keys the library takes: the same shapes as `tilttek/crafting`.
 *
 * @internal
 */
final class Text
{
    /** The longest key of a craft: room is kept for the suffixes `/craft`, `/start` and `/finish` of its inventory. */
    public const int MAX_KEY_LENGTH = 184;

    private const string CODE = '/^(?=.{1,96}\z)[a-z][a-z0-9_-]*(?:\.[a-z0-9_-]+)*\z/';

    private const string KEY = '/^[\x21-\x7E]{1,184}\z/';

    /**
     * @throws InvalidLarpCrafting
     */
    public static function code(string $code, string $what): string
    {
        if (!self::isCode($code)) {
            throw InvalidLarpCrafting::because(\sprintf('The code of %s is 1 to 96 lowercase letters, digits, "_", "-" or single dots between them, starting with a letter; "%s" is not.', $what, $code));
        }

        return $code;
    }

    /**
     * Whether a text has the shape of a code.
     */
    public static function isCode(string $code): bool
    {
        return 1 === preg_match(self::CODE, $code);
    }

    /**
     * @throws InvalidLarpCrafting
     */
    public static function key(string $key): string
    {
        if (1 !== preg_match(self::KEY, $key)) {
            throw InvalidLarpCrafting::because(\sprintf('The key of a craft is 1 to %d visible ASCII characters, without spaces.', self::MAX_KEY_LENGTH));
        }

        return $key;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

/**
 * The identifiers of needs and pledges: 1 to 64 lower-case letters, digits, "_", "." or "-", without a colon, so
 * that a need and a pledge make one key.
 *
 * @internal
 */
final class Identifier
{
    private function __construct()
    {
    }

    public static function check(string $id, string $of): void
    {
        if (1 !== preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D', $id)) {
            throw InvalidLarpEconomy::because(\sprintf('"%s" is not the identifier of a %s: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter or a digit.', $id, $of));
        }
    }
}

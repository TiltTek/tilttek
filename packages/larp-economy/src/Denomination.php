<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

/**
 * One coin of a coin system — gold, silver, copper —: a code and its value in base units.
 */
final readonly class Denomination
{
    public const int MAX_VALUE = 1_000_000_000;

    public function __construct(
        public string $code,
        public int $value,
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_]{0,31}$/D', $code)) {
            throw InvalidLarpEconomy::because(\sprintf('"%s" is not a coin code: 1 to 32 lower-case letters, digits and "_", starting with a letter.', $code));
        }

        if ($value < 1 || $value > self::MAX_VALUE) {
            throw InvalidLarpEconomy::because(\sprintf('A coin is worth 1 to %d base units; "%s" is worth %d.', self::MAX_VALUE, $code, $value));
        }
    }
}

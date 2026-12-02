<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine;

use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * The values of a row as the drivers give them: an integer, or a text of digits for a driver that reads every column
 * as text; a text; a text or null.
 *
 * @internal
 */
final class Rows
{
    private function __construct()
    {
    }

    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && 1 === preg_match('/^-?\d{1,18}$/D', $value)) {
            return (int) $value;
        }

        throw InvalidReadingQuest::because('A column of the reading tables holds an integer.');
    }

    public static function nullableInteger(mixed $value): ?int
    {
        return null === $value ? null : self::integer($value);
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidReadingQuest::because('A column of the reading tables holds a text.');
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }
}

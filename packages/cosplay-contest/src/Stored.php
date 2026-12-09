<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Closure;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * The checks of the stored forms: the exact keys of a map, the plain types, and the place of a refusal.
 *
 * @internal
 */
final class Stored
{
    private function __construct()
    {
    }

    /**
     * @param list<string> $keys
     *
     * @return array<mixed>
     *
     * @throws InvalidCosplayContest when the value is not a map of exactly these keys
     */
    public static function map(mixed $value, array $keys, string $place): array
    {
        $value = self::array($value, $place);
        $given = array_keys($value);
        $missing = array_diff($keys, $given);
        $unknown = array_diff($given, $keys);

        if ([] !== $missing || [] !== $unknown) {
            throw InvalidCosplayContest::at($place, \sprintf('the keys are %s; %s.', implode(', ', $keys), [] !== $missing ? 'missing '.implode(', ', $missing) : 'unknown '.implode(', ', array_map(static fn (int|string $key): string => Text::shown((string) $key), $unknown))));
        }

        return $value;
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidCosplayContest when the value is not an array
     */
    private static function array(mixed $value, string $place): array
    {
        return \is_array($value) ? $value : throw InvalidCosplayContest::at($place, 'a map.');
    }

    /**
     * @return list<mixed>
     *
     * @throws InvalidCosplayContest when the value is not a list
     */
    public static function list(mixed $value, string $place): array
    {
        return \is_array($value) && array_is_list($value) ? $value : throw InvalidCosplayContest::at($place, 'a list.');
    }

    /**
     * @return list<string>
     *
     * @throws InvalidCosplayContest when the value is not a list of texts
     */
    public static function strings(mixed $value, string $place): array
    {
        $strings = [];

        foreach (self::list($value, $place) as $index => $item) {
            $strings[] = self::string($item, \sprintf('%s[%d]', $place, $index));
        }

        return $strings;
    }

    /**
     * @throws InvalidCosplayContest when the value is not a text
     */
    public static function string(mixed $value, string $place): string
    {
        return \is_string($value) ? $value : throw InvalidCosplayContest::at($place, 'a text.');
    }

    /**
     * @throws InvalidCosplayContest when the value is not a text or null
     */
    public static function nullableString(mixed $value, string $place): ?string
    {
        return null === $value ? null : self::string($value, $place);
    }

    /**
     * @throws InvalidCosplayContest when the value is not a whole number
     */
    public static function int(mixed $value, string $place): int
    {
        return \is_int($value) ? $value : throw InvalidCosplayContest::at($place, 'a whole number.');
    }

    /**
     * @throws InvalidCosplayContest when the value is not a whole number or null
     */
    public static function nullableInt(mixed $value, string $place): ?int
    {
        return null === $value ? null : self::int($value, $place);
    }

    /**
     * @throws InvalidCosplayContest when the value is not true or false
     */
    public static function bool(mixed $value, string $place): bool
    {
        return \is_bool($value) ? $value : throw InvalidCosplayContest::at($place, 'true or false.');
    }

    /**
     * Runs `$build`, and names `$place` in a refusal that does not name a place yet.
     *
     * @template T
     *
     * @param Closure(): T $build
     *
     * @return T
     *
     * @throws InvalidCosplayContest when `$build` refuses a value
     */
    public static function wrapped(string $place, Closure $build): mixed
    {
        try {
            return $build();
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            throw str_starts_with($invalidCosplayContest->getMessage(), $place) ? $invalidCosplayContest : InvalidCosplayContest::at($place, $invalidCosplayContest->getMessage());
        }
    }
}

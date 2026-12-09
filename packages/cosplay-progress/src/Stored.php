<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Closure;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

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
     * @throws InvalidCosplayProgress when the value is not a map of exactly these keys
     */
    public static function map(mixed $value, array $keys, string $place): array
    {
        $value = self::array($value, $place);
        $given = array_keys($value);
        $missing = array_diff($keys, $given);
        $unknown = array_diff($given, $keys);

        if ([] !== $missing || [] !== $unknown) {
            throw InvalidCosplayProgress::at($place, \sprintf('the keys are %s; %s.', implode(', ', $keys), [] !== $missing ? 'missing '.implode(', ', $missing) : 'unknown '.implode(', ', array_map(static fn (int|string $key): string => Text::shown((string) $key), $unknown))));
        }

        return $value;
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidCosplayProgress when the value is not an array
     */
    private static function array(mixed $value, string $place): array
    {
        return \is_array($value) ? $value : throw InvalidCosplayProgress::at($place, 'a map.');
    }

    /**
     * @return list<mixed>
     *
     * @throws InvalidCosplayProgress when the value is not a list
     */
    public static function list(mixed $value, string $place): array
    {
        return \is_array($value) && array_is_list($value) ? $value : throw InvalidCosplayProgress::at($place, 'a list.');
    }

    /**
     * @throws InvalidCosplayProgress when the value is not a text
     */
    public static function string(mixed $value, string $place): string
    {
        return \is_string($value) ? $value : throw InvalidCosplayProgress::at($place, 'a text.');
    }

    /**
     * @throws InvalidCosplayProgress when the value is not a text or null
     */
    public static function nullableString(mixed $value, string $place): ?string
    {
        return null === $value ? null : self::string($value, $place);
    }

    /**
     * @throws InvalidCosplayProgress when the value is not a whole number
     */
    public static function int(mixed $value, string $place): int
    {
        return \is_int($value) ? $value : throw InvalidCosplayProgress::at($place, 'a whole number.');
    }

    /**
     * @throws InvalidCosplayProgress when the value is not a whole number or null
     */
    public static function nullableInt(mixed $value, string $place): ?int
    {
        return null === $value ? null : self::int($value, $place);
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
     * @throws InvalidCosplayProgress when `$build` refuses a value
     */
    public static function wrapped(string $place, Closure $build): mixed
    {
        try {
            return $build();
        } catch (InvalidCosplayProgress $invalidCosplayProgress) {
            throw str_starts_with($invalidCosplayProgress->getMessage(), $place) ? $invalidCosplayProgress : InvalidCosplayProgress::at($place, $invalidCosplayProgress->getMessage());
        }
    }
}

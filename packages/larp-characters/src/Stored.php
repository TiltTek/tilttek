<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Closure;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The checks the codecs share: the exact keys of a map, the plain types, and the place of a refusal.
 *
 * @internal
 */
final class Stored
{
    private function __construct()
    {
    }

    /**
     * @param array<mixed> $value
     * @param list<string> $keys
     *
     * @throws InvalidLarpCharacters when a key is missing or unknown
     */
    public static function keys(array $value, array $keys, string $place): void
    {
        $given = array_keys($value);
        $missing = array_diff($keys, $given);
        $unknown = array_diff($given, $keys);

        if ([] !== $missing || [] !== $unknown) {
            throw InvalidLarpCharacters::at($place, \sprintf('the keys are %s; %s.', implode(', ', $keys), [] !== $missing ? 'missing '.implode(', ', $missing) : 'unknown '.implode(', ', array_map(static fn (int|string $key): string => Text::shown((string) $key), $unknown))));
        }
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidLarpCharacters when the value is not an array
     */
    public static function map(mixed $value, string $place): array
    {
        return \is_array($value) ? $value : throw InvalidLarpCharacters::at($place, 'a map.');
    }

    /**
     * @return list<mixed>
     *
     * @throws InvalidLarpCharacters when the value is not a list
     */
    public static function list(mixed $value, string $place): array
    {
        return \is_array($value) && array_is_list($value) ? $value : throw InvalidLarpCharacters::at($place, 'a list.');
    }

    /**
     * @return list<string>
     *
     * @throws InvalidLarpCharacters when the value is not a list of texts
     */
    public static function strings(mixed $value, string $place): array
    {
        $list = self::list($value, $place);

        foreach ($list as $index => $item) {
            self::string($item, \sprintf('%s[%d]', $place, $index));
        }

        /** @var list<string> $list */
        return $list;
    }

    /**
     * @throws InvalidLarpCharacters when the value is not a text
     */
    public static function string(mixed $value, string $place): string
    {
        return \is_string($value) ? $value : throw InvalidLarpCharacters::at($place, 'a text.');
    }

    /**
     * @throws InvalidLarpCharacters when the value is not a text or null
     */
    public static function nullableString(mixed $value, string $place): ?string
    {
        return null === $value ? null : self::string($value, $place);
    }

    /**
     * @throws InvalidLarpCharacters when the value is not an integer
     */
    public static function int(mixed $value, string $place): int
    {
        return \is_int($value) ? $value : throw InvalidLarpCharacters::at($place, 'a whole number.');
    }

    /**
     * Runs `$build`, and names `$place` in a refusal that does not name a place within it yet.
     *
     * @template T
     *
     * @param Closure(): T $build
     *
     * @return T
     *
     * @throws InvalidLarpCharacters when `$build` refuses a value
     */
    public static function wrapped(string $place, Closure $build): mixed
    {
        try {
            return $build();
        } catch (InvalidLarpCharacters $invalidLarpCharacters) {
            throw str_starts_with($invalidLarpCharacters->getMessage(), $place) ? $invalidLarpCharacters : InvalidLarpCharacters::at($place, $invalidLarpCharacters->getMessage());
        }
    }
}

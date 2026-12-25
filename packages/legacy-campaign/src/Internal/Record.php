<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Internal;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;

/**
 * @internal one object of a decoded JSON document, whose values are read by their type or refused by their path
 */
final readonly class Record
{
    private const string DATE = '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}[+-]\d{2}:\d{2}\z/';

    /**
     * @param array<array-key, mixed> $values
     * @param string                  $path   where the object stands in its document, empty at the root
     */
    public function __construct(private array $values, private string $path = '')
    {
    }

    public function string(string $key): string
    {
        $value = $this->values[$key] ?? null;

        return \is_string($value) ? $value : throw $this->refused($key, 'a text');
    }

    public function nullableString(string $key): ?string
    {
        return $this->isNull($key) ? null : $this->string($key);
    }

    public function int(string $key): int
    {
        $value = $this->values[$key] ?? null;

        return \is_int($value) ? $value : throw $this->refused($key, 'a whole number');
    }

    public function nullableInt(string $key): ?int
    {
        return $this->isNull($key) ? null : $this->int($key);
    }

    public function bool(string $key): bool
    {
        $value = $this->values[$key] ?? null;

        return \is_bool($value) ? $value : throw $this->refused($key, 'true or false');
    }

    /** A date as an export writes it, and only that: a day that does not exist is refused, never moved. */
    public function date(string $key): DateTimeImmutable
    {
        $value = $this->string($key);

        if (1 === preg_match(self::DATE, $value)) {
            $date = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339_EXTENDED, $value);

            if ($date instanceof DateTimeImmutable && $date->format(DateTimeInterface::RFC3339_EXTENDED) === $value) {
                return $date;
            }
        }

        throw $this->refused($key, 'a date with its milliseconds and its offset');
    }

    public function record(string $key): self
    {
        $value = $this->values[$key] ?? null;

        return new self(\is_array($value) ? $value : throw $this->refused($key, 'an object'), $this->path($key));
    }

    public function nullableRecord(string $key): ?self
    {
        return $this->isNull($key) ? null : $this->record($key);
    }

    /**
     * @return list<self>
     */
    public function records(string $key, int $max): array
    {
        $items = $this->items($key, $max);
        $records = new self($items, $this->path($key));

        return array_map(static fn (int $index): self => $records->record((string) $index), array_keys($items));
    }

    /**
     * @return list<string>
     */
    public function strings(string $key, int $max): array
    {
        $items = $this->items($key, $max);
        $strings = new self($items, $this->path($key));

        return array_map(static fn (int $index): string => $strings->string((string) $index), array_keys($items));
    }

    /**
     * @return list<mixed>
     */
    private function items(string $key, int $max): array
    {
        $value = $this->values[$key] ?? null;

        if (!\is_array($value) || !array_is_list($value) || \count($value) > $max) {
            throw $this->refused($key, \sprintf('a list of %d at most', $max));
        }

        return $value;
    }

    /** Whether the key is there with a null: a key left out is refused by the reading that follows. */
    private function isNull(string $key): bool
    {
        return \array_key_exists($key, $this->values) && null === $this->values[$key];
    }

    private function path(string $key): string
    {
        return '' === $this->path ? $key : $this->path.'.'.$key;
    }

    private function refused(string $key, string $expected): InvalidLegacyCampaign
    {
        return InvalidLegacyCampaign::because(\sprintf('"%s" is missing, or is not %s.', $this->path($key), $expected));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\Internal\Identifier;
use Tilttek\CharacterRetirement\Internal\Text;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\View\ComputedSheet;

/**
 * A character sheet as it stood when its character's story ended: its name, system and level, its attributes, every
 * value its rules derived, the charges left in each pool, its equipment, and the fields its campaign kept on it.
 *
 * It is a copy, never changed again: the sheet itself lives on in `tilttek/character-sheet`, and a character that
 * comes back goes on from it. `toArray()` writes it as plain values a store keeps as JSON; `fromArray()` reads them back
 * and checks every one, so a document changed outside the library is refused rather than shown.
 */
final readonly class FrozenSheet
{
    /** The most attributes, as `CharacterSheet::MAX_ATTRIBUTES`. */
    public const int MAX_ATTRIBUTES = 64;

    /** The largest attribute, positive or negative, as `CharacterSheet::MAX_ATTRIBUTE`. */
    public const int MAX_ATTRIBUTE = 1_000_000;

    /** The most derived values, as `SheetRules::MAX_DERIVED`. */
    public const int MAX_DERIVED = 200;

    /** The largest value, positive or negative, a formula computes, as `Formula::MAX_VALUE`. */
    public const int MAX_VALUE = 1_000_000_000_000;

    /** The most pools, as `SheetRules::MAX_POOLS`. */
    public const int MAX_POOLS = 32;

    /** The highest level, as `SheetRules::MAX_LEVEL`. */
    public const int MAX_LEVEL = 1_000;

    /** The most items, as `CharacterSheet::MAX_ITEMS`. */
    public const int MAX_ITEMS = 500;

    /** The most of one item, as `Item::MAX_QUANTITY`. */
    public const int MAX_QUANTITY = 10_000;

    /** The most fields of the campaign, as `CharacterSheet::MAX_FIELDS`. */
    public const int MAX_FIELDS = 64;

    /** The largest number, positive or negative, a field holds, as `CharacterSheet::MAX_FIELD_NUMBER`. */
    public const int MAX_FIELD_NUMBER = 1_000_000_000;

    /** The keys of the plain values, in the order `toArray()` writes them. */
    private const array KEYS = ['name', 'system', 'level', 'attributes', 'derived', 'pools', 'items', 'fields'];

    /**
     * @param string                                            $name       the character's name, 1 to 120 characters
     * @param string                                            $system     the key of its game system
     * @param int                                               $level      1 to 1 000
     * @param array<string, int>                                $attributes by key, up to 64
     * @param array<string, int>                                $derived    every value the rules derived, by key, up to
     *                                                                      200
     * @param array<string, int>                                $pools      the charges left in each pool, by key, up to 32
     * @param array<string, array{name: string, quantity: int}> $items      by identifier, up to 500
     * @param array<string, string|int|bool>                    $fields     the fields the campaign kept, by key, up to 64
     *
     * @throws InvalidEnding when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $name,
        public string $system,
        public int $level,
        public array $attributes = [],
        public array $derived = [],
        public array $pools = [],
        public array $items = [],
        public array $fields = [],
    ) {
        Text::name($name, 'The name of a character');
        Text::name($system, 'The key of a system');

        if ($level < 1 || $level > self::MAX_LEVEL) {
            throw InvalidEnding::because(\sprintf('The level of a sheet is 1 to %d.', self::MAX_LEVEL));
        }

        $this->checkNumbers($attributes, self::MAX_ATTRIBUTES, -self::MAX_ATTRIBUTE, self::MAX_ATTRIBUTE, 'an attribute');
        $this->checkNumbers($derived, self::MAX_DERIVED, -self::MAX_VALUE, self::MAX_VALUE, 'a derived value');
        $this->checkNumbers($pools, self::MAX_POOLS, 0, self::MAX_VALUE, 'a pool');

        if (\count($items) > self::MAX_ITEMS) {
            throw InvalidEnding::because(\sprintf('A sheet holds %d items at most.', self::MAX_ITEMS));
        }

        foreach ($items as $id => $item) {
            Identifier::check($id, 'an item');
            Text::name($item['name'], 'The name of an item');

            if ($item['quantity'] < 1 || $item['quantity'] > self::MAX_QUANTITY) {
                throw InvalidEnding::because(\sprintf('The quantity of an item is 1 to %d.', self::MAX_QUANTITY));
            }
        }

        if (\count($fields) > self::MAX_FIELDS) {
            throw InvalidEnding::because(\sprintf('A campaign keeps %d fields at most on a sheet.', self::MAX_FIELDS));
        }

        foreach ($fields as $key => $value) {
            Text::key($key, 'a field');

            if (\is_string($value)) {
                Text::field($value);
            } elseif (\is_int($value) && abs($value) > self::MAX_FIELD_NUMBER) {
                throw InvalidEnding::because(\sprintf('A number of a field is -%d to %d.', self::MAX_FIELD_NUMBER, self::MAX_FIELD_NUMBER));
            }
        }
    }

    /**
     * The sheet as it stands, computed by its rules, with the fields the campaign keeps on it.
     *
     * @throws InvalidEnding when the computed sheet is not of the sheet
     */
    public static function of(CharacterSheet $sheet, ComputedSheet $computed, string $campaign): self
    {
        if ($computed->sheet !== $sheet->id) {
            throw InvalidEnding::because(\sprintf('The computed sheet %s is not the sheet %s.', $computed->sheet, $sheet->id));
        }

        $items = [];
        foreach ($sheet->items as $id => $item) {
            $items[$id] = ['name' => $item->name, 'quantity' => $item->quantity];
        }

        $pools = [];
        foreach ($computed->pools as $key => $pool) {
            $pools[$key] = $pool->remaining();
        }

        return new self(
            $sheet->name,
            $sheet->system,
            $sheet->level,
            $sheet->attributes,
            $computed->derived,
            $pools,
            $items,
            $sheet->fields($campaign),
        );
    }

    /**
     * Reads back the plain values `toArray()` wrote, every key and every type checked.
     *
     * @param array<mixed> $values
     *
     * @throws InvalidEnding when a key is missing or unknown, or a value is not of its type, shape or bounds
     */
    public static function fromArray(array $values): self
    {
        $unknown = array_diff(array_keys($values), self::KEYS);
        if ([] !== $unknown || \count($values) !== \count(self::KEYS)) {
            throw InvalidEnding::because(\sprintf('A frozen sheet holds exactly the keys %s.', implode(', ', self::KEYS)));
        }

        $name = $values['name'];
        $system = $values['system'];
        $level = $values['level'];
        if (!\is_string($name) || !\is_string($system) || !\is_int($level)) {
            throw InvalidEnding::because('The name and the system of a frozen sheet are texts, its level a whole number.');
        }

        return new self(
            $name,
            $system,
            $level,
            self::readNumbers($values['attributes'], 'attributes'),
            self::readNumbers($values['derived'], 'derived'),
            self::readNumbers($values['pools'], 'pools'),
            self::readItems($values['items']),
            self::readFields($values['fields']),
        );
    }

    /**
     * The plain values of the frozen sheet, for a store to keep as JSON; `fromArray()` reads them back.
     *
     * @return array{name: string, system: string, level: int, attributes: array<string, int>, derived: array<string, int>, pools: array<string, int>, items: array<string, array{name: string, quantity: int}>, fields: array<string, string|int|bool>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'system' => $this->system,
            'level' => $this->level,
            'attributes' => $this->attributes,
            'derived' => $this->derived,
            'pools' => $this->pools,
            'items' => $this->items,
            'fields' => $this->fields,
        ];
    }

    /**
     * Whether the other frozen sheet holds the same values, each of the same type and in the same order.
     */
    public function sameAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * @param array<array-key, int> $numbers
     *
     * @throws InvalidEnding
     */
    private function checkNumbers(array $numbers, int $most, int $lowest, int $highest, string $what): void
    {
        if (\count($numbers) > $most) {
            throw InvalidEnding::because(\sprintf('A frozen sheet holds %d keys of %s at most.', $most, $what));
        }

        foreach ($numbers as $key => $value) {
            Text::key((string) $key, $what);

            if ($value < $lowest || $value > $highest) {
                throw InvalidEnding::because(\sprintf('The value of %s is %d to %d.', $what, $lowest, $highest));
            }
        }
    }

    /**
     * @return array<string, int>
     *
     * @throws InvalidEnding
     */
    private static function readNumbers(mixed $values, string $key): array
    {
        if (!\is_array($values)) {
            throw InvalidEnding::because(\sprintf('The %s of a frozen sheet are a map of whole numbers.', $key));
        }

        $numbers = [];
        foreach ($values as $name => $value) {
            if (!\is_string($name) || !\is_int($value)) {
                throw InvalidEnding::because(\sprintf('The %s of a frozen sheet are a map of whole numbers.', $key));
            }

            $numbers[$name] = $value;
        }

        return $numbers;
    }

    /**
     * @return array<string, array{name: string, quantity: int}>
     *
     * @throws InvalidEnding
     */
    private static function readItems(mixed $values): array
    {
        if (!\is_array($values)) {
            throw InvalidEnding::because('The items of a frozen sheet are a map of names and quantities.');
        }

        $items = [];
        foreach ($values as $id => $item) {
            if (!\is_string($id) || !\is_array($item) || 2 !== \count($item)
                || !isset($item['name'], $item['quantity']) || !\is_string($item['name']) || !\is_int($item['quantity'])) {
                throw InvalidEnding::because('The items of a frozen sheet are a map of names and quantities.');
            }

            $items[$id] = ['name' => $item['name'], 'quantity' => $item['quantity']];
        }

        return $items;
    }

    /**
     * @return array<string, string|int|bool>
     *
     * @throws InvalidEnding
     */
    private static function readFields(mixed $values): array
    {
        if (!\is_array($values)) {
            throw InvalidEnding::because('The fields of a frozen sheet are a map of texts, whole numbers and booleans.');
        }

        $fields = [];
        foreach ($values as $key => $value) {
            if (!\is_string($key) || !(\is_string($value) || \is_int($value) || \is_bool($value))) {
                throw InvalidEnding::because('The fields of a frozen sheet are a map of texts, whole numbers and booleans.');
            }

            $fields[$key] = $value;
        }

        return $fields;
    }
}

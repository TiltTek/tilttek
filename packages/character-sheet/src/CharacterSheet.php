<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Internal\Identifier;
use Tilttek\CharacterSheet\Internal\Text;

/**
 * A character, kept by its owner outside any campaign: its game system, name and level, the value of each attribute of
 * the system, its equipment, the charges spent from its pools, and the fields each campaign it joins keeps of its own.
 *
 * It is an immutable value checked for its shape; the bounds of its system are checked by `CharacterSheets` against the
 * rules of that system.
 */
final readonly class CharacterSheet
{
    /** The most attributes a sheet holds. */
    public const int MAX_ATTRIBUTES = 64;

    /** The largest value, positive or negative, of an attribute. */
    public const int MAX_ATTRIBUTE = 1_000_000;

    /** The most items of one sheet. */
    public const int MAX_ITEMS = 500;

    /** The most campaigns one sheet joins at once. */
    public const int MAX_CAMPAIGNS = 32;

    /** The most fields one campaign keeps on a sheet. */
    public const int MAX_FIELDS = 64;

    /** The largest number, positive or negative, a campaign field holds. */
    public const int MAX_FIELD_NUMBER = 1_000_000_000;

    /** @var array<string, Item> by identifier, in the order given */
    public array $items;

    /**
     * @param string                                        $id         the sheet's identifier
     * @param string                                        $owner      the identifier of the member who keeps it
     * @param string                                        $system     the key of its game system
     * @param string                                        $name       1 to 120 characters
     * @param array<string, int>                            $attributes the value of each attribute, by key
     * @param int                                           $level      1 to 1 000
     * @param array<array-key, Item>                        $items      up to 500, each identifier once
     * @param array<string, int>                            $spent      the charges spent, by pool, 1 or more each
     * @param array<string, array<string, string|int|bool>> $campaigns  the fields of each campaign joined, by campaign
     *                                                                  then by key
     * @param int                                           $version    its version in the store, 0 for a new one
     *
     * @throws InvalidSheet when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $id,
        public string $owner,
        public string $system,
        public string $name,
        public array $attributes = [],
        public int $level = 1,
        array $items = [],
        public array $spent = [],
        public array $campaigns = [],
        public int $version = 0,
    ) {
        Identifier::check($id, 'a sheet');
        Identifier::check($owner, 'an owner');
        Text::name($system, 'The key of a system');
        Text::name($name, 'The name of a character');

        if (\count($attributes) > self::MAX_ATTRIBUTES) {
            throw InvalidSheet::because(\sprintf('A sheet holds %d attributes at most.', self::MAX_ATTRIBUTES));
        }

        foreach ($attributes as $value) {
            if (abs($value) > self::MAX_ATTRIBUTE) {
                throw InvalidSheet::because(\sprintf('An attribute is -%d to %d.', self::MAX_ATTRIBUTE, self::MAX_ATTRIBUTE));
            }
        }

        if ($level < 1 || $level > SheetRules::MAX_LEVEL) {
            throw InvalidSheet::because(\sprintf('The level of a sheet is 1 to %d.', SheetRules::MAX_LEVEL));
        }

        if (\count($items) > self::MAX_ITEMS) {
            throw InvalidSheet::because(\sprintf('A sheet holds %d items at most.', self::MAX_ITEMS));
        }

        $byId = [];
        foreach ($items as $item) {
            if (isset($byId[$item->id])) {
                throw InvalidSheet::because(\sprintf('The item %s comes twice on the sheet.', $item->id));
            }

            $byId[$item->id] = $item;
        }

        foreach ($spent as $pool => $charges) {
            Text::key($pool, 'a pool');

            if ($charges < 1 || $charges > Formula::MAX_VALUE) {
                throw InvalidSheet::because(\sprintf('The charges spent from a pool are 1 to %d; a pool with none spent is left out.', Formula::MAX_VALUE));
            }
        }

        if (\count($campaigns) > self::MAX_CAMPAIGNS) {
            throw InvalidSheet::because(\sprintf('A sheet joins %d campaigns at most.', self::MAX_CAMPAIGNS));
        }

        foreach ($campaigns as $campaign => $fields) {
            $this->checkFields($campaign, $fields);
        }

        if ($version < 0) {
            throw InvalidSheet::because('The version of a sheet is 0 or more.');
        }

        $this->items = $byId;
    }

    /**
     * The item, or null when the sheet has none of the identifier.
     */
    public function item(string $id): ?Item
    {
        return $this->items[$id] ?? null;
    }

    /**
     * Whether the sheet joined the campaign.
     */
    public function joined(string $campaign): bool
    {
        return isset($this->campaigns[$campaign]);
    }

    /**
     * The fields a campaign keeps on the sheet, by key; none when the sheet did not join it.
     *
     * @return array<string, string|int|bool>
     */
    public function fields(string $campaign): array
    {
        return $this->campaigns[$campaign] ?? [];
    }

    /**
     * Whether the other sheet holds the same values, its version aside: the same name, attributes, level, items in the
     * same order, charges spent and campaign fields, each of the same type.
     */
    public function sameAs(self $other): bool
    {
        return $this->id === $other->id
            && $this->owner === $other->owner
            && $this->system === $other->system
            && $this->name === $other->name
            && $this->attributes === $other->attributes
            && $this->level === $other->level
            && $this->itemValues($this->items) === $this->itemValues($other->items)
            && $this->spent === $other->spent
            && $this->campaigns === $other->campaigns;
    }

    /**
     * The sheet with some of its values changed, checked again.
     *
     * @param ?array<string, int>                            $attributes
     * @param ?array<array-key, Item>                        $items
     * @param ?array<string, int>                            $spent
     * @param ?array<string, array<string, string|int|bool>> $campaigns
     *
     * @throws InvalidSheet when a value is out of its shape or its bounds
     */
    public function with(
        ?string $name = null,
        ?array $attributes = null,
        ?int $level = null,
        ?array $items = null,
        ?array $spent = null,
        ?array $campaigns = null,
        ?int $version = null,
    ): self {
        return new self(
            $this->id,
            $this->owner,
            $this->system,
            $name ?? $this->name,
            $attributes ?? $this->attributes,
            $level ?? $this->level,
            $items ?? $this->items,
            $spent ?? $this->spent,
            $campaigns ?? $this->campaigns,
            $version ?? $this->version,
        );
    }

    /**
     * @param array<string, Item> $items
     *
     * @return array<string, array{0: string, 1: int, 2: bool, 3: array<string, int>}> by identifier
     */
    private function itemValues(array $items): array
    {
        return array_map(static fn (Item $item): array => [$item->name, $item->quantity, $item->equipped, $item->bonuses], $items);
    }

    /**
     * @param array<string, string|int|bool> $fields
     *
     * @throws InvalidSheet
     */
    private function checkFields(string $campaign, array $fields): void
    {
        Identifier::check($campaign, 'a campaign');

        if (\count($fields) > self::MAX_FIELDS) {
            throw InvalidSheet::because(\sprintf('A campaign keeps %d fields at most on a sheet.', self::MAX_FIELDS));
        }

        foreach ($fields as $key => $value) {
            Text::key($key, 'a field');

            if (\is_string($value)) {
                Text::field($value, \sprintf('The field "%s"', $key));
            } elseif (\is_int($value) && abs($value) > self::MAX_FIELD_NUMBER) {
                throw InvalidSheet::because(\sprintf('A number of a field is -%d to %d.', self::MAX_FIELD_NUMBER, self::MAX_FIELD_NUMBER));
            }
        }
    }
}

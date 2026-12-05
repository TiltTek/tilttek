<?php

declare(strict_types=1);

namespace Tilttek\Inventory\CharacterSheet;

use Phil\Resource\ResourceReference;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Item as SheetItem;
use Tilttek\Inventory\Item;

/**
 * The optional integration with `tilttek/character-sheet`: what a carrier has equipped in an inventory, seen by its
 * sheet as items that give to the stats its formulas read as `gear.<stat>`.
 *
 * ```php
 * $gear = new SheetGear(['mail' => ['armour' => 5], 'boots' => ['stealth' => 1]]);
 * $sheet = $gear->onto($sheets->get('sheet-1'), $ada, $inventories->items($inventory));
 * new SheetCalculator()->compute($sheet, $rules)->value('defence');   // the chain mail of the inventory counted
 * ```
 *
 * Only the items equipped directly on the carrier count, and only those whose key has bonuses: an item without any
 * gives nothing to a stat. Each becomes a sheet item under `inventory.` then its key, with its name and its quantity,
 * up to the most a sheet item holds; what it gives counts once, whatever its quantity. The sheet given is never kept:
 * the items of the inventory stay in the inventory, and an item the sheet keeps of its own under `inventory.` is taken
 * for one an earlier call put there.
 *
 * It needs `tilttek/character-sheet`, which this package only suggests. It keeps no state: one instance serves every
 * request.
 */
final readonly class SheetGear
{
    /** What comes before the key of an inventory item in the identifier of its sheet item. */
    public const string PREFIX = 'inventory.';

    /**
     * @param array<string, array<string, int>> $bonuses what each item gives while equipped, by the key of the item in
     *                                                   the inventory then by stat, within the bounds of a sheet item
     *
     * @throws InvalidSheet when the key of an item does not make the identifier of a sheet item, or its bonuses are
     *                      beyond the bounds of a sheet item
     */
    public function __construct(
        private array $bonuses,
    ) {
        foreach ($bonuses as $key => $stats) {
            new SheetItem(self::PREFIX.$key, 'bonuses', bonuses: $stats);
        }
    }

    /**
     * The sheet items of what the carrier has equipped among the inventory items given, in their order.
     *
     * @param iterable<Item> $items the items of an inventory, as `Inventories::items()` gives them
     *
     * @return list<SheetItem>
     *
     * @throws InvalidSheet when the name of an item holds a character a sheet item refuses, such as a zero-width space
     */
    public function items(ResourceReference $carrier, iterable $items): array
    {
        $gear = [];
        foreach ($items as $item) {
            $bonuses = $this->bonuses[$item->key] ?? [];
            if ([] !== $bonuses && $item->equipped && $carrier->equals($item->place->carrier ?? $carrier)) {
                $gear[] = new SheetItem(self::PREFIX.$item->key, $item->name, min($item->quantity, SheetItem::MAX_QUANTITY), true, $bonuses);
            }
        }

        return $gear;
    }

    /**
     * The sheet with the items of what the carrier has equipped after its own, in place of those an earlier call put
     * there: the sheet to compute, never to keep.
     *
     * @param iterable<Item> $items the items of an inventory, as `Inventories::items()` gives them
     *
     * @throws InvalidSheet when the name of an item holds a character a sheet item refuses, or the sheet would hold
     *                      more items than it may
     */
    public function onto(CharacterSheet $sheet, ResourceReference $carrier, iterable $items): CharacterSheet
    {
        $own = array_filter($sheet->items, static fn (SheetItem $item): bool => !str_starts_with($item->id, self::PREFIX));

        return $sheet->with(items: [...$own, ...$this->items($carrier, $items)]);
    }
}

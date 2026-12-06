<?php

declare(strict_types=1);

namespace Tilttek\Inventory\CharacterSheet;

use Closure;
use Phil\Resource\ResourceReference;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\SheetNotFound;
use Tilttek\Inventory\CarryRules;
use Tilttek\Inventory\Contract\CarrierCapacity;
use Tilttek\Inventory\Inventory;

/**
 * The optional integration with `tilttek/character-sheet`: the capacity of a carrier read from a value of its sheet —
 * by default the derived value `carry`, which the rules of a system give as `str * 15` —, the rules' default when the
 * carrier has no sheet.
 *
 * ```php
 * $capacity = new SheetCapacity($sheets, static fn (ResourceReference $carrier): ?string => $sheetOf[$carrier->toString()] ?? null);
 * $inventories = new Inventories($store, $clock, $rules, $capacity);
 * $inventories->load($inventory, $ada)->capacity;   // 210 for a strength of 14
 * ```
 *
 * The application says which sheet is a carrier's; a carrier it gives none, whose sheet is not found or whose system
 * has no rules, or whose sheet computes no such value, has the rules' default. The value is that of the sheet as it is
 * kept: what the carrier has equipped in the inventory counts only when the application keeps it on the sheet.
 *
 * It needs `tilttek/character-sheet`, which this package only suggests. It keeps no state: one instance serves every
 * request.
 */
final readonly class SheetCapacity implements CarrierCapacity
{
    /** The value of the sheet read by default. */
    public const string VALUE = 'carry';

    /**
     * @param Closure(ResourceReference): ?string $sheetOf the identifier of a carrier's sheet, null when it has none
     * @param string                              $value   the name of the value read, as a formula reads it: a derived
     *                                                     value, an attribute, the level or `gear.<stat>`
     */
    public function __construct(
        private CharacterSheets $sheets,
        private Closure $sheetOf,
        private string $value = self::VALUE,
    ) {
    }

    /**
     * @throws InvalidFormula when a formula of the carrier's sheet divides by zero or goes beyond its bounds
     */
    public function capacity(Inventory $inventory, ResourceReference $carrier, CarryRules $rules): int
    {
        $sheet = ($this->sheetOf)($carrier);
        if (null === $sheet) {
            return $rules->defaultCapacity;
        }

        try {
            return $this->sheets->compute($sheet)->values()[$this->value] ?? $rules->defaultCapacity;
        } catch (SheetNotFound) {
            return $rules->defaultCapacity;
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\View\ComputedSheet;
use Tilttek\CharacterSheet\View\Pool;

/**
 * Computes a sheet by the rules of its system. It keeps no state: one instance serves every request.
 */
final readonly class SheetCalculator
{
    /**
     * @param array<string, int> $adjustments added to attributes before anything is derived from them — what a
     *                                        condition, a spell or a curse changes for a while —, by attribute
     *
     * @throws InvalidSheet   when the rules are those of another system, or an adjustment is for an attribute the sheet
     *                        does not hold or beyond the bounds of an attribute
     * @throws InvalidFormula when a formula divides by zero or goes beyond `Formula::MAX_VALUE`
     */
    public function compute(CharacterSheet $sheet, SheetRules $rules, array $adjustments = []): ComputedSheet
    {
        if ($rules->systemKey() !== $sheet->system) {
            throw InvalidSheet::because(\sprintf('The sheet %s is of the system %s, not %s.', $sheet->id, $sheet->system, $rules->systemKey()));
        }

        $attributes = $sheet->attributes;
        foreach ($adjustments as $key => $amount) {
            if (!isset($attributes[$key])) {
                throw InvalidSheet::because(\sprintf('The sheet %s has no attribute "%s" to adjust.', $sheet->id, $key));
            }

            if (abs($amount) > CharacterSheet::MAX_ATTRIBUTE) {
                throw InvalidSheet::because(\sprintf('An adjustment is -%d to %d.', CharacterSheet::MAX_ATTRIBUTE, CharacterSheet::MAX_ATTRIBUTE));
            }

            $attributes[$key] += $amount;
        }

        $gear = array_fill_keys($rules->gear, 0);
        foreach ($sheet->items as $item) {
            if ($item->equipped) {
                foreach ($item->bonuses as $stat => $amount) {
                    $gear[$stat] = ($gear[$stat] ?? 0) + $amount;
                }
            }
        }

        $values = array_replace([SheetRules::LEVEL => $sheet->level], $attributes);
        foreach ($gear as $stat => $amount) {
            $values[SheetRules::GEAR.$stat] = $amount;
        }

        $derived = [];
        foreach ($rules->derived as $key => $formula) {
            $values[$key] = $derived[$key] = $formula->evaluate($values);
        }

        $pools = [];
        foreach ($rules->pools as $pool) {
            $pools[$pool] = new Pool($derived[$pool], $sheet->spent[$pool] ?? 0);
        }

        return new ComputedSheet($sheet->id, $sheet->level, $attributes, $gear, $derived, $pools);
    }
}

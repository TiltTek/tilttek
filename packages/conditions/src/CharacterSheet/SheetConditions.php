<?php

declare(strict_types=1);

namespace Tilttek\Conditions\CharacterSheet;

use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\SheetCalculator;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\View\ComputedSheet;
use Tilttek\Conditions\Conditions;
use Tilttek\Conditions\Effect\StatValue;
use Tilttek\Conditions\Exception\InvalidCondition;

/**
 * The optional integration with `tilttek/character-sheet`: a character's conditions counted on its sheet. What the
 * conditions change on attributes is counted before anything is derived from them, so the derived values and the pools
 * follow; what they change on a derived value, on the level or on `gear.<stat>` is counted on the value computed.
 *
 * ```php
 * $sheetConditions = new SheetConditions($conditions);
 * $sheetConditions->compute('sheet-1', $sheet, $rules)->value('defence');  // weakened: str_mod follows str
 * $sheetConditions->effective('sheet-1', $sheet, $rules)['defence'];       // a StatValue, with its contributions
 * ```
 *
 * It needs `tilttek/character-sheet`, which this package only suggests. It keeps no state: one instance serves every
 * request.
 */
final readonly class SheetConditions
{
    public function __construct(
        private Conditions $conditions,
        private SheetCalculator $calculator = new SheetCalculator(),
    ) {
    }

    /**
     * The sheet computed by its rules, with the difference the character's conditions make on each attribute as its
     * adjustment.
     *
     * @param string $character the identifier the conditions know the character by, often the sheet's
     *
     * @throws InvalidCondition when the identifier is not one, or an attribute is beyond the bounds of the conditions
     * @throws InvalidSheet     when the rules are those of another system, or the conditions move an attribute by more
     *                          than an adjustment allows
     * @throws InvalidFormula   when a formula divides by zero or goes beyond `Formula::MAX_VALUE`
     */
    public function compute(string $character, CharacterSheet $sheet, SheetRules $rules): ComputedSheet
    {
        $adjustments = [];
        foreach ($this->conditions->effective($character, $sheet->attributes) as $attribute => $stat) {
            $adjustments[$attribute] = $stat->value - $stat->base;
        }

        return $this->calculator->compute($sheet, $rules, $adjustments);
    }

    /**
     * Every value of the sheet once the conditions are counted, by the name a formula reads it and in the order of
     * `ComputedSheet::values()`: an attribute from the value kept on the sheet, any other value from the value computed
     * with the attributes adjusted, each with the modifiers that made the difference.
     *
     * @param string $character the identifier the conditions know the character by, often the sheet's
     *
     * @return array<string, StatValue>
     *
     * @throws InvalidCondition when the identifier is not one, or a value is beyond the bounds of the conditions
     * @throws InvalidSheet     when the rules are those of another system, or the conditions move an attribute by more
     *                          than an adjustment allows
     * @throws InvalidFormula   when a formula divides by zero or goes beyond `Formula::MAX_VALUE`
     */
    public function effective(string $character, CharacterSheet $sheet, SheetRules $rules): array
    {
        $computed = $this->compute($character, $sheet, $rules);

        return $this->conditions->effective($character, [...$computed->values(), ...$sheet->attributes]);
    }
}

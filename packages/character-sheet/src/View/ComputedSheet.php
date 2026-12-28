<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\View;

use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\CharacterSheet\SheetRules;

/**
 * A sheet computed by the rules of its system: the level, each attribute once the adjustments are counted, what the
 * equipped items give to each stat, each derived value, and each pool.
 */
final readonly class ComputedSheet
{
    /**
     * @param array<string, int>  $attributes by key, adjustments counted
     * @param array<string, int>  $gear       what the equipped items give, by stat
     * @param array<string, int>  $derived    by key, in the order of the rules
     * @param array<string, Pool> $pools      by key, in the order of the rules
     */
    public function __construct(
        public string $sheet,
        public int $level,
        public array $attributes,
        public array $gear,
        public array $derived,
        public array $pools,
    ) {
    }

    /**
     * The value a formula reads by the name: the level, an attribute, a derived value or `gear.<stat>`.
     *
     * @throws SheetRefused when the sheet has no such value
     */
    public function value(string $name): int
    {
        return $this->values()[$name] ?? throw SheetRefused::because(\sprintf('The sheet %s has no value "%s".', $this->sheet, $name));
    }

    /**
     * Every value by the name a formula reads it, as `tilttek/conditions` and an inventory's capacity read the
     * statistics of a character: the level, the attributes, the derived values and the gear.
     *
     * @return array<string, int>
     */
    public function values(): array
    {
        $values = array_replace([SheetRules::LEVEL => $this->level], $this->attributes, $this->derived);

        foreach ($this->gear as $stat => $amount) {
            $values[SheetRules::GEAR.$stat] = $amount;
        }

        return $values;
    }

    /**
     * @return array{sheet: string, level: int, attributes: array<string, int>, gear: array<string, int>, derived: array<string, int>, pools: array<string, array{maximum: int, spent: int, remaining: int}>}
     */
    public function toArray(): array
    {
        return [
            'sheet' => $this->sheet,
            'level' => $this->level,
            'attributes' => $this->attributes,
            'gear' => $this->gear,
            'derived' => $this->derived,
            'pools' => array_map(static fn (Pool $pool): array => $pool->toArray(), $this->pools),
        ];
    }
}

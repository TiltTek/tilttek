<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Benchmark;

use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Formula;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\SheetCalculator;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

/**
 * What a page does with a sheet: compute a full sheet — 6 attributes, 60 derived values, 4 pools, 200 items of which 40
 * equipped — at each display, and build the rules of a system — parsing and ordering its 60 formulas — when a worker
 * warms up.
 */
final readonly class SheetBench
{
    private GameSystem $system;

    /** @var array<string, string> */
    private array $formulas;

    private SheetRules $rules;

    private CharacterSheet $sheet;

    public function __construct()
    {
        $source = new Provenance('Bench', Licence::Owned);
        $keys = ['str', 'dex', 'con', 'int', 'wis', 'cha'];
        $this->system = new GameSystem('bench', new Translations(['en' => 'Bench']), $source, attributes: array_map(
            static fn (string $key): Attribute => new Attribute($key, new Translations(['en' => $key]), $source, minimum: 1, maximum: 30),
            $keys,
        ));

        $formulas = [];
        foreach ($keys as $key) {
            $formulas[$key.'_mod'] = '('.$key.' - 10) / 2';
        }

        foreach (range(1, 50) as $index) {
            $key = $keys[$index % 6];
            $formulas['skill_'.$index] = $key.'_mod + clamp(level / 4 + 2, 2, 6) + gear.skill_'.($index % 10);
        }

        $formulas['defence'] = '10 + min(dex_mod, 3) + gear.armour';
        $formulas['hit_points'] = 'max(1, (8 + con_mod) * level)';
        $formulas['ki'] = 'level + wis_mod';
        $formulas['slots'] = 'max(0, level / 2 + int_mod)';
        $this->formulas = $formulas;
        $this->rules = new SheetRules($this->system, $formulas, ['hit_points', 'ki', 'slots', 'skill_1'], 20);

        $items = [];
        foreach (range(1, 200) as $index) {
            $items[] = new Item('item-'.$index, 'Item '.$index, 1, 0 === $index % 5, ['skill_'.($index % 10) => 1, 'armour' => $index % 3]);
        }

        $this->sheet = new CharacterSheet('sheet-1', 'member-1', 'bench', 'Bench', array_fill_keys($keys, 14), 11, $items, ['hit_points' => 12, 'ki' => 2]);
    }

    /**
     * @Revs(100)
     *
     * @Iterations(3)
     */
    public function benchCompute(): void
    {
        new SheetCalculator()->compute($this->sheet, $this->rules);
    }

    /**
     * @Revs(20)
     *
     * @Iterations(3)
     */
    public function benchRules(): void
    {
        new SheetRules($this->system, $this->formulas, ['hit_points', 'ki', 'slots', 'skill_1'], 20);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(3)
     */
    public function benchParse(): void
    {
        Formula::parse('str_mod + clamp(level / 4 + 2, 2, 6) + gear.skill_3');
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit\Fixture;

use Tilttek\CharacterSheet\SheetRules;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

/**
 * The game systems of the tests: "lanterns", three attributes from 1 to 20 and one without bounds, and its sheet rules.
 */
final class Systems
{
    private function __construct()
    {
    }

    /**
     * @param list<string> $extra keys of more attributes, without bounds
     */
    public static function lanterns(array $extra = []): GameSystem
    {
        $source = new Provenance('Lanterns', Licence::Owned);
        $attributes = [
            new Attribute('str', new Translations(['en' => 'Strength']), $source, minimum: 1, maximum: 20),
            new Attribute('dex', new Translations(['en' => 'Dexterity']), $source, minimum: 1, maximum: 20),
            new Attribute('con', new Translations(['en' => 'Constitution']), $source, minimum: 1, maximum: 20),
            new Attribute('luck', new Translations(['en' => 'Luck']), $source),
        ];
        foreach ($extra as $key) {
            $attributes[] = new Attribute($key, new Translations(['en' => $key]), $source);
        }

        return new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), $source, attributes: $attributes);
    }

    public static function rules(): SheetRules
    {
        return new SheetRules(self::lanterns(), [
            'str_mod' => '(str - 10) / 2',
            'dex_mod' => '(dex - 10) / 2',
            'defence' => '10 + dex_mod + gear.armour',
            'carry' => 'str * 15',
            'ki' => 'level',
            'hit_points' => 'max(1, (8 + (con - 10) / 2) * level)',
        ], ['ki', 'hit_points'], 10);
    }

    /**
     * @param list<string> $more other attributes, each worth 4
     *
     * @return array<string, int>
     */
    public static function attributes(array $more = []): array
    {
        return ['str' => 14, 'dex' => 12, 'con' => 10, 'luck' => 0] + array_fill_keys($more, 4);
    }
}

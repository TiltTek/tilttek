<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit\Fixture;

use Tilttek\CharacterSheet\SheetRules;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

/**
 * The game system of the tests, "lanterns": three attributes from 1 to 20 and one without bounds, a few derived values
 * and two pools.
 */
final class Systems
{
    private function __construct()
    {
    }

    public static function lanterns(): GameSystem
    {
        $source = new Provenance('Lanterns', Licence::Owned);

        return new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), $source, attributes: [
            new Attribute('str', new Translations(['en' => 'Strength']), $source, minimum: 1, maximum: 20),
            new Attribute('dex', new Translations(['en' => 'Dexterity']), $source, minimum: 1, maximum: 20),
            new Attribute('con', new Translations(['en' => 'Constitution']), $source, minimum: 1, maximum: 20),
            new Attribute('luck', new Translations(['en' => 'Luck']), $source),
        ]);
    }

    public static function rules(): SheetRules
    {
        return new SheetRules(self::lanterns(), [
            'str_mod' => '(str - 10) / 2',
            'defence' => '10 + gear.armour',
            'ki' => 'level',
            'hit_points' => 'max(1, (8 + (con - 10) / 2) * level)',
        ], ['ki', 'hit_points'], 10);
    }

    /**
     * @return array<string, int>
     */
    public static function attributes(): array
    {
        return ['str' => 14, 'dex' => 12, 'con' => 10, 'luck' => 0];
    }
}

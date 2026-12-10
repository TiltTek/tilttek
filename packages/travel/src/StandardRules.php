<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * Rules, terrains and transports to start with, written for this library and tied to no published game: a table that
 * plays a system with its own travel rules builds its own `TravelRules` and `Transport`s.
 */
final class StandardRules
{
    public const string ID = 'standard';

    public const string VERSION = '1.0';

    public const string ROAD = 'road';

    public const string TRAIL = 'trail';

    public const string PLAINS = 'plains';

    public const string FOREST = 'forest';

    public const string HILLS = 'hills';

    public const string MOUNTAINS = 'mountains';

    public const string SWAMP = 'swamp';

    public const string DESERT = 'desert';

    public const string RIVER = 'river';

    public const string SEA = 'sea';

    public const array TERRAINS = [
        self::ROAD,
        self::TRAIL,
        self::PLAINS,
        self::FOREST,
        self::HILLS,
        self::MOUNTAINS,
        self::SWAMP,
        self::DESERT,
        self::RIVER,
        self::SEA,
    ];

    /**
     * Eight hours on the move in a day of twenty-four, a hazard on one stage in five, one ration per traveller a day,
     * a twentieth of the speed lost per point of fatigue.
     */
    public static function rules(): TravelRules
    {
        return new TravelRules(
            self::ID,
            self::VERSION,
            travelMinutes: 480,
            stageMinutes: 1_440,
            hazardChance: 20,
            paces: [
                Pace::Slow->value => new PaceRule(75, fatigue: -1, hazardChance: -5),
                Pace::Normal->value => new PaceRule(100),
                Pace::Fast->value => new PaceRule(130, fatigue: 1, hazardChance: 10),
            ],
            hazards: [
                new Hazard('lost-trail', 3, [self::FOREST, self::HILLS, self::MOUNTAINS, self::SWAMP], delayMinutes: 180),
                new Hazard('storm', 2, delayMinutes: 240, fatigue: 1),
                new Hazard('spoiled-rations', 2, rations: 2),
                new Hazard('rockslide', 1, [self::HILLS, self::MOUNTAINS], delayMinutes: 360, fatigue: 1),
                new Hazard('flooded-ford', 1, [self::TRAIL, self::PLAINS, self::FOREST], delayMinutes: 240),
                new Hazard('mire', 2, [self::SWAMP], delayMinutes: 120, fatigue: 1),
                new Hazard('sandstorm', 2, [self::DESERT], delayMinutes: 300, fatigue: 1),
                new Hazard('rough-water', 2, [self::RIVER, self::SEA], delayMinutes: 180),
            ],
            rationsPerTraveller: 1,
            fatiguePenalty: 5,
        );
    }

    public static function onFoot(): Transport
    {
        return new Transport('on-foot', 4_000, [
            self::ROAD => 100,
            self::TRAIL => 110,
            self::PLAINS => 125,
            self::FOREST => 150,
            self::HILLS => 175,
            self::MOUNTAINS => 250,
            self::SWAMP => 250,
            self::DESERT => 175,
        ]);
    }

    public static function horse(): Transport
    {
        return new Transport('horse', 6_000, [
            self::ROAD => 100,
            self::TRAIL => 120,
            self::PLAINS => 110,
            self::FOREST => 175,
            self::HILLS => 175,
            self::MOUNTAINS => 350,
            self::SWAMP => 400,
            self::DESERT => 150,
        ]);
    }

    /**
     * Slower than walkers off the road, and stopped by mountains, swamps and deserts.
     */
    public static function wagon(): Transport
    {
        return new Transport('wagon', 3_500, [
            self::ROAD => 100,
            self::TRAIL => 150,
            self::PLAINS => 175,
            self::FOREST => 300,
            self::HILLS => 300,
        ]);
    }

    public static function boat(): Transport
    {
        return new Transport('boat', 5_000, [
            self::RIVER => 100,
            self::SEA => 100,
        ]);
    }

    /**
     * @return list<Transport>
     */
    public static function transports(): array
    {
        return [self::onFoot(), self::horse(), self::wagon(), self::boat()];
    }
}

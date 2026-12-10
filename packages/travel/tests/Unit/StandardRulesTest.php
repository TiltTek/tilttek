<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Hazard;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\PaceRule;
use Tilttek\Travel\Route;
use Tilttek\Travel\StandardRules;
use Tilttek\Travel\Transport;

#[CoversClass(StandardRules::class)]
final class StandardRulesTest extends TestCase
{
    public function testTheStandardRulesAreFixed(): void
    {
        $rules = StandardRules::rules();

        self::assertSame(['standard', '1.0', 480, 1_440, 20, 1, 5], [$rules->id, $rules->version, $rules->travelMinutes, $rules->stageMinutes, $rules->hazardChance, $rules->rationsPerTraveller, $rules->fatiguePenalty]);
        self::assertSame(
            ['slow' => [75, -1, -5], 'normal' => [100, 0, 0], 'fast' => [130, 1, 10]],
            array_map(static fn (PaceRule $rule): array => [$rule->speedPercent, $rule->fatigue, $rule->hazardChance], $rules->paces),
        );
        self::assertSame([
            ['lost-trail', 3, ['forest', 'hills', 'mountains', 'swamp'], 180, 0, 0],
            ['storm', 2, [], 240, 1, 0],
            ['spoiled-rations', 2, [], 0, 0, 2],
            ['rockslide', 1, ['hills', 'mountains'], 360, 1, 0],
            ['flooded-ford', 1, ['trail', 'plains', 'forest'], 240, 0, 0],
            ['mire', 2, ['swamp'], 120, 1, 0],
            ['sandstorm', 2, ['desert'], 300, 1, 0],
            ['rough-water', 2, ['river', 'sea'], 180, 0, 0],
        ], array_map(static fn (Hazard $hazard): array => [$hazard->id, $hazard->weight, $hazard->terrains, $hazard->delayMinutes, $hazard->fatigue, $hazard->rations], $rules->hazards));
        self::assertSame(Pace::Normal, Pace::from('normal'));
    }

    public function testTheStandardTransportsAreFixed(): void
    {
        self::assertSame([
            'on-foot' => [4_000, ['road' => 100, 'trail' => 110, 'plains' => 125, 'forest' => 150, 'hills' => 175, 'mountains' => 250, 'swamp' => 250, 'desert' => 175]],
            'horse' => [6_000, ['road' => 100, 'trail' => 120, 'plains' => 110, 'forest' => 175, 'hills' => 175, 'mountains' => 350, 'swamp' => 400, 'desert' => 150]],
            'wagon' => [3_500, ['road' => 100, 'trail' => 150, 'plains' => 175, 'forest' => 300, 'hills' => 300]],
            'boat' => [5_000, ['river' => 100, 'sea' => 100]],
        ], array_combine(
            array_map(static fn (Transport $transport): string => $transport->id, StandardRules::transports()),
            array_map(static fn (Transport $transport): array => [$transport->metresPerHour, $transport->costs], StandardRules::transports()),
        ));
    }

    public function testEachStandardTransportIsGivenByItsName(): void
    {
        self::assertSame(['on-foot', 'horse', 'wagon', 'boat'], [StandardRules::onFoot()->id, StandardRules::horse()->id, StandardRules::wagon()->id, StandardRules::boat()->id]);
    }

    public function testEveryTerrainIsCrossedBySomeTransportAndNoOtherIsListed(): void
    {
        $crossed = [];

        foreach (StandardRules::transports() as $transport) {
            $crossed += $transport->costs;
        }

        self::assertEqualsCanonicalizing(StandardRules::TERRAINS, array_keys($crossed));
        self::assertSame(['road', 'trail', 'plains', 'forest', 'hills', 'mountains', 'swamp', 'desert', 'river', 'sea'], StandardRules::TERRAINS);
    }

    /**
     * The watch of 19 November: the short pass suits walkers, the wagon gains by the valley.
     */
    public function testTheWalkersTakeThePassAndTheWagonTheValley(): void
    {
        $pass = Route::of(new Leg('road', 5_000), new Leg('mountains', 10_000), new Leg('road', 5_000));
        $valley = Route::of(new Leg('road', 25_000), new Leg('hills', 8_000), new Leg('road', 10_000));

        self::assertSame($pass, StandardRules::onFoot()->quickest($pass, $valley));
        self::assertSame($valley, StandardRules::wagon()->quickest($pass, $valley));
    }
}

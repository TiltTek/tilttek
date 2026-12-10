<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\ImpassableTerrain;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Exception\TravelExceptionInterface;
use Tilttek\Travel\Guard;
use Tilttek\Travel\Hazard;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\PaceRule;
use Tilttek\Travel\Route;
use Tilttek\Travel\Transport;
use Tilttek\Travel\TravelRules;

#[CoversClass(Guard::class)]
#[CoversClass(Leg::class)]
#[CoversClass(Route::class)]
#[CoversClass(Transport::class)]
#[CoversClass(PaceRule::class)]
#[CoversClass(Hazard::class)]
#[CoversClass(TravelRules::class)]
#[CoversClass(InvalidTravel::class)]
#[CoversClass(ImpassableTerrain::class)]
final class ValuesTest extends TestCase
{
    #[TestWith(['a'])]
    #[TestWith(['high-pass-2'])]
    public function testASlugIsAccepted(string $slug): void
    {
        self::assertSame($slug, Guard::slug($slug, 'A terrain'));
    }

    #[TestWith([''])]
    #[TestWith(['High'])]
    #[TestWith(['a--b'])]
    #[TestWith(['-a'])]
    #[TestWith(['a-'])]
    #[TestWith(["a\n"])]
    #[TestWith(['a b'])]
    public function testASlugOutOfShapeIsRefused(string $slug): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A terrain is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.');

        Guard::slug($slug, 'A terrain');
    }

    public function testASlugIsAtMost64Bytes(): void
    {
        self::assertSame(str_repeat('a', 64), Guard::slug(str_repeat('a', 64), 'A terrain'));

        $this->expectException(InvalidTravel::class);
        Guard::slug(str_repeat('a', 65), 'A terrain');
    }

    public function testANumberIsCheckedAgainstItsBounds(): void
    {
        self::assertSame(1, Guard::between(1, 1, 3, 'A count'));
        self::assertSame(3, Guard::between(3, 1, 3, 'A count'));

        try {
            Guard::between(0, 1, 3, 'A count');
            self::fail('A number under its bounds is refused.');
        } catch (InvalidTravel $invalidTravel) {
            self::assertSame('A count is 1 to 3, not 0.', $invalidTravel->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('A count is 1 to 3, not 4.');
        Guard::between(4, 1, 3, 'A count');
    }

    public function testALegIsATerrainAndAPositiveLength(): void
    {
        $leg = new Leg('forest', Leg::MAX_METRES);

        self::assertSame('forest', $leg->terrain);
        self::assertSame(10_000_000, $leg->metres);
        self::assertSame(1, new Leg('forest', 1)->metres);
    }

    #[TestWith(['Forest', 10, 'A terrain is lowercase'])]
    #[TestWith(['forest', 0, 'The metres of a leg is 1 to 10000000, not 0.'])]
    #[TestWith(['forest', 10_000_001, 'The metres of a leg is 1 to 10000000, not 10000001.'])]
    public function testALegOutOfShapeIsRefused(string $terrain, int $metres, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Leg($terrain, $metres);
    }

    public function testARouteAddsItsLegs(): void
    {
        $route = new Route(['a' => new Leg('road', 1_000), 'b' => new Leg('forest', 500)]);

        self::assertSame(1_500, $route->metres);
        self::assertSame(['road', 'forest'], array_map(static fn (Leg $leg): string => $leg->terrain, $route->legs));
        self::assertSame([0, 1], array_keys($route->legs));
    }

    public function testARouteHasOneToAThousandLegs(): void
    {
        self::assertCount(Route::MAX_LEGS, new Route(array_fill(0, 1_000, new Leg('road', 1)))->legs);

        try {
            new Route([]);
            self::fail('An empty route is refused.');
        } catch (InvalidTravel $invalidTravel) {
            self::assertSame('A route has 1 to 1000 legs, not 0.', $invalidTravel->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('A route has 1 to 1000 legs, not 1001.');
        new Route(array_fill(0, 1_001, new Leg('road', 1)));
    }

    public function testARouteIsReversed(): void
    {
        $route = Route::of(new Leg('road', 1_000), new Leg('forest', 500))->reversed();

        self::assertSame(['forest', 'road'], array_map(static fn (Leg $leg): string => $leg->terrain, $route->legs));
        self::assertSame(1_500, $route->metres);
    }

    public function testTheRestOfARouteStartsWhereTheGroupStands(): void
    {
        $route = Route::of(new Leg('road', 1_000), new Leg('forest', 500), new Leg('hills', 200));

        self::assertSame($route->legs, $route->from(0)->legs);
        self::assertSame([['forest', 500], ['hills', 200]], $this->legs($route->from(1_000)));
        self::assertSame([['forest', 1], ['hills', 200]], $this->legs($route->from(1_499)));
        self::assertSame([['road', 1], ['forest', 500], ['hills', 200]], $this->legs($route->from(999)));
        self::assertSame([['hills', 1]], $this->legs($route->from(1_699)));
        self::assertSame($route->legs[2], $route->from(1_500)->legs[0]);
    }

    #[TestWith([-1])]
    #[TestWith([1_700])]
    public function testTheRestOfARouteStartsOnTheRoute(int $position): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A starting position is 0 to 1699, not %d.', $position));

        Route::of(new Leg('road', 1_000), new Leg('forest', 700))->from($position);
    }

    public function testThePositionWhereTwoLegsMeetBelongsToTheNextLeg(): void
    {
        $route = Route::of(new Leg('road', 1_000), new Leg('forest', 500));

        self::assertSame('road', $route->terrainAt(0));
        self::assertSame('road', $route->terrainAt(999));
        self::assertSame('forest', $route->terrainAt(1_000));
        self::assertSame('forest', $route->terrainAt(1_500));

        $long = Route::of(new Leg('road', 1_000), new Leg('forest', 500), new Leg('hills', 200), new Leg('swamp', 300));

        self::assertSame('hills', $long->terrainAt(1_600));
        self::assertSame('swamp', $long->terrainAt(1_700));

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A position is 0 to 1500, not 1501.');
        $route->terrainAt(1_501);
    }

    public function testATransportCostsEachTerrainItCrosses(): void
    {
        $wagon = new Transport('wagon', 3_500, ['road' => 100, 'forest' => 300]);

        self::assertSame('wagon', $wagon->id);
        self::assertSame(3_500, $wagon->metresPerHour);
        self::assertSame(['road' => 100, 'forest' => 300], $wagon->costs);
        self::assertSame(300, $wagon->costOf('forest'));
        self::assertTrue($wagon->canCross('road'));
        self::assertFalse($wagon->canCross('mountains'));
        self::assertSame(['mountains', 'swamp'], $wagon->blockedOn(Route::of(new Leg('mountains', 1), new Leg('road', 1), new Leg('swamp', 1), new Leg('mountains', 1))));
        self::assertSame([], $wagon->blockedOn(Route::of(new Leg('road', 1))));

        $this->expectException(ImpassableTerrain::class);
        $this->expectExceptionMessageIsOrContains('The transport "wagon" cannot cross the terrain "mountains".');
        $wagon->costOf('mountains');
    }

    public function testTheMovingMinutesCompareTwoWays(): void
    {
        $walker = new Transport('walker', 4_000, ['road' => 100, 'mountains' => 250]);
        $wagon = new Transport('wagon', 3_500, ['road' => 100]);
        $pass = Route::of(new Leg('mountains', 12_000));
        $valley = Route::of(new Leg('road', 30_000));

        self::assertSame(450, $walker->movingMinutes($pass));
        self::assertSame(450, $walker->movingMinutes($valley));
        self::assertSame(515, $wagon->movingMinutes($valley));
        self::assertSame(1, $walker->movingMinutes(Route::of(new Leg('road', 1))));
        self::assertNull($wagon->movingMinutes(Route::of(new Leg('road', 1), new Leg('mountains', 1))));
        self::assertSame($pass, $walker->quickest($pass, $valley));
        self::assertSame($valley, $walker->quickest(Route::of(new Leg('mountains', 13_000)), $valley));
        self::assertSame($valley, $wagon->quickest($pass, $valley));
        self::assertNull($wagon->quickest($pass));
        self::assertNull($wagon->quickest());
        self::assertSame(15 + 30 + 15, $walker->movingMinutes(Route::of(new Leg('road', 1_000), new Leg('mountains', 800), new Leg('road', 1_000))));
        // 2 metres at 421 %, at 101 metres an hour: 842 × 60 / 10 100 is 5.0019… minutes, so 6.
        self::assertSame(6, new Transport('slow', 101, ['road' => 421])->movingMinutes(Route::of(new Leg('road', 2))));
        self::assertSame(100, new Transport('digits', 1_000, ['42' => 100])->costOf('42'));
    }

    /**
     * @param array<array-key, int> $costs
     */
    #[TestWith(['Wagon', 1_000, [], 'A transport is lowercase'])]
    #[TestWith(['wagon', 99, [], 'The metres per hour of a transport is 100 to 200000, not 99.'])]
    #[TestWith(['wagon', 200_001, [], 'The metres per hour of a transport is 100 to 200000, not 200001.'])]
    #[TestWith(['wagon', 1_000, ['Road' => 100], 'A terrain is lowercase'])]
    #[TestWith(['wagon', 1_000, ['road' => 9], 'The cost of a terrain is 10 to 10000, not 9.'])]
    #[TestWith(['wagon', 1_000, ['road' => 10_001], 'The cost of a terrain is 10 to 10000, not 10001.'])]
    public function testATransportOutOfShapeIsRefused(string $id, int $metresPerHour, array $costs, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Transport($id, $metresPerHour, $costs);
    }

    public function testTheBoundsOfATransportAreAccepted(): void
    {
        self::assertSame(100, new Transport('slow', 100, ['road' => 10])->metresPerHour);
        self::assertSame(['road' => 10_000], new Transport('fast', 200_000, ['road' => 10_000])->costs);
    }

    public function testAPaceRuleHoldsItsEffects(): void
    {
        $rule = new PaceRule(130, 1, 10);

        self::assertSame([130, 1, 10], [$rule->speedPercent, $rule->fatigue, $rule->hazardChance]);
        self::assertSame([0, 0], [new PaceRule(100)->fatigue, new PaceRule(100)->hazardChance]);
        self::assertSame([10, -9, -100], [new PaceRule(10, -9, -100)->speedPercent, new PaceRule(10, -9, -100)->fatigue, new PaceRule(10, -9, -100)->hazardChance]);
        self::assertSame([400, 9, 100], [new PaceRule(400, 9, 100)->speedPercent, new PaceRule(400, 9, 100)->fatigue, new PaceRule(400, 9, 100)->hazardChance]);
    }

    #[TestWith([9, 0, 0, 'The speed of a pace, in percent is 10 to 400, not 9.'])]
    #[TestWith([401, 0, 0, 'The speed of a pace, in percent is 10 to 400, not 401.'])]
    #[TestWith([100, -10, 0, 'The fatigue of a pace is -9 to 9, not -10.'])]
    #[TestWith([100, 10, 0, 'The fatigue of a pace is -9 to 9, not 10.'])]
    #[TestWith([100, 0, -101, 'The hazard chance of a pace is -100 to 100, not -101.'])]
    #[TestWith([100, 0, 101, 'The hazard chance of a pace is -100 to 100, not 101.'])]
    public function testAPaceRuleOutOfBoundsIsRefused(int $speed, int $fatigue, int $chance, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new PaceRule($speed, $fatigue, $chance);
    }

    public function testAHazardHoldsWhatItCosts(): void
    {
        $hazard = new Hazard('rockslide', 1_000, ['hills', 'mountains', 'hills'], 1_440, 9, 1_000);

        self::assertSame(['rockslide', 1_000, ['hills', 'mountains'], 1_440, 9, 1_000], [$hazard->id, $hazard->weight, $hazard->terrains, $hazard->delayMinutes, $hazard->fatigue, $hazard->rations]);
        self::assertTrue($hazard->canHappenOn('mountains'));
        self::assertFalse($hazard->canHappenOn('road'));

        $anywhere = new Hazard('storm');

        self::assertSame([1, [], 0, 0, 0], [$anywhere->weight, $anywhere->terrains, $anywhere->delayMinutes, $anywhere->fatigue, $anywhere->rations]);
        self::assertTrue($anywhere->canHappenOn('road'));
        self::assertSame(['road'], new Hazard('a', terrains: ['x' => 'road'])->terrains);
    }

    /**
     * @param array<array-key, string> $terrains
     */
    #[TestWith(['Storm', 1, [], 0, 0, 0, 'A hazard is lowercase'])]
    #[TestWith(['storm', 0, [], 0, 0, 0, 'The weight of a hazard is 1 to 1000, not 0.'])]
    #[TestWith(['storm', 1_001, [], 0, 0, 0, 'The weight of a hazard is 1 to 1000, not 1001.'])]
    #[TestWith(['storm', 1, ['Road'], 0, 0, 0, 'A terrain is lowercase'])]
    #[TestWith(['storm', 1, [], -1, 0, 0, 'The delay of a hazard, in minutes is 0 to 1440, not -1.'])]
    #[TestWith(['storm', 1, [], 1_441, 0, 0, 'The delay of a hazard, in minutes is 0 to 1440, not 1441.'])]
    #[TestWith(['storm', 1, [], 0, -1, 0, 'The fatigue of a hazard is 0 to 9, not -1.'])]
    #[TestWith(['storm', 1, [], 0, 10, 0, 'The fatigue of a hazard is 0 to 9, not 10.'])]
    #[TestWith(['storm', 1, [], 0, 0, -1, 'The rations a hazard costs is 0 to 1000, not -1.'])]
    #[TestWith(['storm', 1, [], 0, 0, 1_001, 'The rations a hazard costs is 0 to 1000, not 1001.'])]
    public function testAHazardOutOfShapeIsRefused(string $id, int $weight, array $terrains, int $delay, int $fatigue, int $rations, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Hazard($id, $weight, $terrains, $delay, $fatigue, $rations);
    }

    public function testRulesHoldTheirVersionPacesAndHazards(): void
    {
        $storm = new Hazard('storm');
        $mire = new Hazard('mire', terrains: ['swamp']);
        $rules = new TravelRules('house', '2.0.1', 480, 1_440, 20, $this->paces(), ['x' => $storm, 'y' => $mire], 2, 5);

        self::assertSame(['house', '2.0.1', 480, 1_440, 20, 2, 5], [$rules->id, $rules->version, $rules->travelMinutes, $rules->stageMinutes, $rules->hazardChance, $rules->rationsPerTraveller, $rules->fatiguePenalty]);
        self::assertSame([$storm, $mire], $rules->hazards);
        self::assertSame(['slow', 'normal', 'fast'], array_keys($rules->paces));
        self::assertSame(130, $rules->pace(Pace::Fast)->speedPercent);
        self::assertSame([$storm, $mire], $rules->hazardsOn('swamp'));
        self::assertSame([$storm], $rules->hazardsOn('road'));
        self::assertSame([$storm], new TravelRules('house', '1', 60, 60, 0, self::paces(), [$mire, $storm])->hazardsOn('road'));

        $defaults = new TravelRules('house', '1', 1, 60, 0, $this->paces());

        self::assertSame([[], 1, 10], [$defaults->hazards, $defaults->rationsPerTraveller, $defaults->fatiguePenalty]);
        self::assertSame(10_080, new TravelRules('house', '99999.99999.99999', 1_440, 10_080, 100, $this->paces(), array_map(static fn (int $i): Hazard => new Hazard('h'.$i), range(1, 200)), 100, 10)->stageMinutes);
        self::assertSame(0, new TravelRules('house', '1', 60, 60, 0, $this->paces(), [], 0, 0)->fatiguePenalty);
    }

    public function testThePacesOfTheRulesKeepTheOrderOfThePaces(): void
    {
        $paces = $this->paces();
        $rules = new TravelRules('house', '1', 60, 60, 0, [Pace::Fast->value => $paces['fast'], Pace::Slow->value => $paces['slow'], Pace::Normal->value => $paces['normal']]);

        self::assertSame(['slow', 'normal', 'fast'], array_keys($rules->paces));
    }

    /**
     * @param array<array-key, mixed> $paces
     * @param list<Hazard>            $hazards
     */
    #[TestWith(['House', '1', 60, 60, 0, null, [], 1, 10, 'A rule set is lowercase'])]
    #[TestWith(['house', '1.0.0.0', 60, 60, 0, null, [], 1, 10, 'A version is one to three numbers joined by dots, such as 1.0.'])]
    #[TestWith(['house', 'v1', 60, 60, 0, null, [], 1, 10, 'A version is one to three numbers joined by dots, such as 1.0.'])]
    #[TestWith(['house', "1\n", 60, 60, 0, null, [], 1, 10, 'A version is one to three numbers joined by dots, such as 1.0.'])]
    #[TestWith(['house', '123456', 60, 60, 0, null, [], 1, 10, 'A version is one to three numbers joined by dots, such as 1.0.'])]
    #[TestWith(['house', '1', 0, 60, 0, null, [], 1, 10, 'The travel minutes of a stage is 1 to 1440, not 0.'])]
    #[TestWith(['house', '1', 1_441, 1_441, 0, null, [], 1, 10, 'The travel minutes of a stage is 1 to 1440, not 1441.'])]
    #[TestWith(['house', '1', 30, 59, 0, null, [], 1, 10, 'The fictional minutes of a stage is 60 to 10080, not 59.'])]
    #[TestWith(['house', '1', 480, 479, 0, null, [], 1, 10, 'The fictional minutes of a stage is 480 to 10080, not 479.'])]
    #[TestWith(['house', '1', 480, 10_081, 0, null, [], 1, 10, 'The fictional minutes of a stage is 480 to 10080, not 10081.'])]
    #[TestWith(['house', '1', 60, 60, -1, null, [], 1, 10, 'The hazard chance of a stage is 0 to 100, not -1.'])]
    #[TestWith(['house', '1', 60, 60, 101, null, [], 1, 10, 'The hazard chance of a stage is 0 to 100, not 101.'])]
    #[TestWith(['house', '1', 60, 60, 0, null, [], -1, 10, 'The rations of a traveller per stage is 0 to 100, not -1.'])]
    #[TestWith(['house', '1', 60, 60, 0, null, [], 101, 10, 'The rations of a traveller per stage is 0 to 100, not 101.'])]
    #[TestWith(['house', '1', 60, 60, 0, null, [], 1, -1, 'The speed lost per point of fatigue, in percent is 0 to 10, not -1.'])]
    #[TestWith(['house', '1', 60, 60, 0, null, [], 1, 11, 'The speed lost per point of fatigue, in percent is 0 to 10, not 11.'])]
    #[TestWith(['house', '1', 60, 60, 0, ['slow' => true, 'normal' => true], [], 1, 10, 'The rules give a rule for each pace, and for nothing else.'])]
    #[TestWith(['house', '1', 60, 60, 0, ['slow' => true, 'normal' => true, 'fast' => true, 'run' => true], [], 1, 10, 'The rules give a rule for each pace, and for nothing else.'])]
    #[TestWith(['house', '1', 60, 60, 0, ['slow' => true, 'normal' => true, 'run' => true], [], 1, 10, 'The rules give no rule for the pace "fast".'])]
    public function testRulesOutOfShapeAreRefused(string $id, string $version, int $travel, int $stage, int $chance, ?array $paces, array $hazards, int $rations, int $penalty, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        $rule = new PaceRule(100);
        $paces = null === $paces ? $this->paces() : array_map(static fn (): PaceRule => $rule, $paces);

        new TravelRules($id, $version, $travel, $stage, $chance, $paces, $hazards, $rations, $penalty);
    }

    public function testRulesHoldEachHazardOnceAndAtMostTwoHundred(): void
    {
        try {
            new TravelRules('house', '1', 60, 60, 0, $this->paces(), [new Hazard('storm'), new Hazard('storm', 2)]);
            self::fail('A hazard given twice is refused.');
        } catch (InvalidTravel $invalidTravel) {
            self::assertSame('The rules hold the hazard "storm" twice.', $invalidTravel->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('The rules hold 0 to 200 hazards, not 201.');
        new TravelRules('house', '1', 60, 60, 0, $this->paces(), array_map(static fn (int $i): Hazard => new Hazard('h'.$i), range(1, 201)));
    }

    public function testEveryExceptionIsOfTheLibrary(): void
    {
        self::assertInstanceOf(TravelExceptionInterface::class, InvalidTravel::because('Why.'));
        self::assertInstanceOf(TravelExceptionInterface::class, ImpassableTerrain::for('boat', 'road'));
        self::assertSame('Why.', InvalidTravel::because('Why.')->getMessage());
    }

    /**
     * @return array<string, PaceRule>
     */
    private function paces(): array
    {
        return [Pace::Slow->value => new PaceRule(75), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(130)];
    }

    /**
     * @return list<array{string, int}>
     */
    private function legs(Route $route): array
    {
        return array_map(static fn (Leg $leg): array => [$leg->terrain, $leg->metres], $route->legs);
    }
}

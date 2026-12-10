<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\ImpassableTerrain;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Hazard;
use Tilttek\Travel\Journey;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\PaceRule;
use Tilttek\Travel\Planner;
use Tilttek\Travel\Route;
use Tilttek\Travel\Stage;
use Tilttek\Travel\StandardRules;
use Tilttek\Travel\Transport;
use Tilttek\Travel\TravelRules;

#[CoversClass(Planner::class)]
#[CoversClass(Journey::class)]
#[CoversClass(Stage::class)]
final class PlannerTest extends TestCase
{
    /**
     * The example of the 3 December watch: a 23 km trail between the village and the mine, 10 km a day.
     */
    public function testTheWayBackIsCutFromItsOwnStart(): void
    {
        $route = Route::of(new Leg('trail', 15_000), new Leg('hills', 8_000));
        $planner = new Planner($this->rules());
        $walker = $this->walker();

        $out = $planner->plan($route, $walker, Pace::Normal, 'seed');
        $back = $planner->plan($route->reversed(), $walker, Pace::Normal, 'seed');

        self::assertSame([[0, 10_000], [10_000, 20_000], [20_000, 23_000]], $this->spans($out));
        self::assertSame([[0, 10_000], [10_000, 20_000], [20_000, 23_000]], $this->spans($back));
        self::assertSame('hills', $back->route->legs[0]->terrain);
    }

    public function testAStageCoversTheTravelMinutesAndTheLastStageEndsOnArrival(): void
    {
        $journey = new Planner($this->rules())->plan(Route::of(new Leg('trail', 23_000)), $this->walker(), Pace::Normal, 'seed', startsAt: 1_000);

        [$first, $second, $last] = $journey->stages;

        self::assertSame([1, 2, 3], [$first->number, $second->number, $last->number]);
        self::assertSame([600, 600, 180], [$first->travelMinutes, $second->travelMinutes, $last->travelMinutes]);
        self::assertSame([1_000, 2_440], [$first->startsAt, $first->endsAt]);
        self::assertSame([2_440, 3_880], [$second->startsAt, $second->endsAt]);
        self::assertSame([3_880, 4_060], [$last->startsAt, $last->endsAt]);
        self::assertSame([false, false, true], [$first->arrives, $second->arrives, $last->arrives]);
        self::assertSame(10_000, $first->metres);
        self::assertSame(3_000, $last->metres);
        self::assertSame(1_000, $journey->startsAt);
        self::assertSame(4_060, $journey->endsAt());
        self::assertSame(3_060, $journey->minutes());
        self::assertSame(2, $journey->days());
        self::assertSame($last, $journey->lastStage());
        self::assertSame($second, $journey->stage(2));
        self::assertNull($journey->stage(4));
    }

    #[TestWith([0, 1_439, 0])]
    #[TestWith([0, 1_440, 1])]
    #[TestWith([1_439, 1_440, 1])]
    #[TestWith([1_440, 1_439, 0])]
    #[TestWith([1_440, 2_879, 1])]
    public function testTheDaysAreTheMidnightsCrossed(int $startsAt, int $minutes, int $days): void
    {
        $rules = $this->rules(travelMinutes: 60, stageMinutes: 60);
        $route = Route::of(new Leg('trail', intdiv(1_000 * $minutes, 60)));

        $journey = new Planner($rules)->plan($route, $this->walker(), Pace::Normal, 'seed', startsAt: $startsAt);

        self::assertSame($startsAt + $minutes, $journey->endsAt());
        self::assertSame($days, $journey->days());
    }

    public function testEachTerrainCostsTheTimeTheTransportGivesIt(): void
    {
        $walker = new Transport('walker', 1_000, ['trail' => 100, 'forest' => 200]);
        $route = Route::of(new Leg('trail', 5_000), new Leg('forest', 5_000));

        $journey = new Planner($this->rules())->plan($route, $walker, Pace::Normal, 'seed');

        self::assertSame([[0, 7_500], [7_500, 10_000]], $this->spans($journey));
        self::assertSame(300, $journey->lastStage()->travelMinutes);
    }

    public function testAStretchTakesWholeMinutesRoundedUp(): void
    {
        $journey = new Planner($this->rules())->plan(Route::of(new Leg('trail', 1_001)), $this->walker(), Pace::Normal, 'seed');

        self::assertSame(61, $journey->lastStage()->travelMinutes);
    }

    /**
     * 1 962 metres at a cost of 11, at 101 metres an hour, 73 % of the speed and 91 % left by fatigue: 193.0000015
     * minutes, so 194.
     */
    public function testAStretchRoundsUpEvenTheSmallestFraction(): void
    {
        $rules = self::rules(paces: [Pace::Slow->value => new PaceRule(100), Pace::Normal->value => new PaceRule(73), Pace::Fast->value => new PaceRule(100)], fatiguePenalty: 1);

        $journey = new Planner($rules)->plan(Route::of(new Leg('trail', 1_962)), new Transport('slow', 101, ['trail' => 11]), Pace::Normal, 'seed', fatigue: 9);

        self::assertSame(194, $journey->lastStage()->travelMinutes);
    }

    public function testTheMinutesOfEveryLegCrossedAreAdded(): void
    {
        $journey = new Planner(self::rules())->plan(Route::of(new Leg('trail', 1_000), new Leg('hills', 2_000)), self::walker(), Pace::Normal, 'seed');

        self::assertSame(180, $journey->lastStage()->travelMinutes);
        self::assertSame(1, $journey->travellers);
        self::assertSame(1, $journey->rations());
    }

    public function testAStretchThatTakesExactlyTheMinutesLeftIsFinishedInTheStage(): void
    {
        $rules = $this->rules(travelMinutes: 61);
        $route = Route::of(new Leg('trail', 1_001), new Leg('trail', 5_000));

        $journey = new Planner($rules)->plan($route, $this->walker(), Pace::Normal, 'seed');

        self::assertSame([0, 1_001], [$journey->stages[0]->from, $journey->stages[0]->to]);
        self::assertSame(61, $journey->stages[0]->travelMinutes);
    }

    public function testATransportMayNotCrossEveryTerrain(): void
    {
        $route = Route::of(new Leg('road', 1_000), new Leg('swamp', 1_000), new Leg('mountains', 1_000));

        $this->expectException(ImpassableTerrain::class);
        $this->expectExceptionMessageIsOrContains('The transport "wagon" cannot cross the terrain "swamp".');

        new Planner(StandardRules::rules())->plan($route, StandardRules::wagon(), Pace::Normal, 'seed');
    }

    public function testThePaceSetsTheSpeed(): void
    {
        $rules = $this->rules(paces: [Pace::Slow->value => new PaceRule(50), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(200)]);
        $planner = new Planner($rules);
        $route = Route::of(new Leg('trail', 20_000));

        self::assertSame(20_000, $planner->plan($route, $this->walker(), Pace::Fast, 'seed')->stages[0]->to);
        self::assertSame(5_000, $planner->plan($route, $this->walker(), Pace::Slow, 'seed')->stages[0]->to);
        self::assertSame(Pace::Slow, $planner->plan($route, $this->walker(), Pace::Slow, 'seed')->stages[0]->pace);
    }

    public function testFatigueGrowsWithThePaceAndSlowsTheGroup(): void
    {
        $rules = $this->rules(paces: [Pace::Slow->value => new PaceRule(100, -1), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(100, 4)], fatiguePenalty: 10);
        $planner = new Planner($rules);
        $route = Route::of(new Leg('trail', 30_000));

        $fast = $planner->plan($route, $this->walker(), Pace::Fast, 'seed');

        self::assertSame([[0, 10_000], [10_000, 16_000], [16_000, 18_000], [18_000, 19_000]], \array_slice($this->spans($fast), 0, 4));
        self::assertSame([4, 8, 9, 9], array_map(static fn (Stage $stage): int => $stage->fatigue, \array_slice($fast->stages, 0, 4)));
        self::assertSame(9, $fast->fatigue());

        $slow = $planner->plan($route, $this->walker(), Pace::Slow, 'seed', fatigue: 2);

        self::assertSame([[0, 8_000], [8_000, 17_000], [17_000, 27_000], [27_000, 30_000]], $this->spans($slow));
        self::assertSame([1, 0, 0, 0], array_map(static fn (Stage $stage): int => $stage->fatigue, $slow->stages));
        self::assertSame(2, $slow->startFatigue);
    }

    public function testAHazardCostsTimeFatigueAndRations(): void
    {
        $rules = $this->rules(hazardChance: 100, hazards: [new Hazard('storm', delayMinutes: 120, fatigue: 2, rations: 3)], rationsPerTraveller: 2);

        $journey = new Planner($rules)->plan(Route::of(new Leg('trail', 12_000)), $this->walker(), Pace::Normal, 'seed', 4);
        [$first, $last] = $journey->stages;

        self::assertSame('storm', $first->hazard?->id);
        self::assertSame([480, 120, 8_000], [$first->travelMinutes, $first->delayMinutes, $first->to]);
        self::assertSame(2, $first->fatigue);
        self::assertSame(11, $first->rations);
        self::assertSame(4, $last->fatigue);
        self::assertSame(1_440 + 120 + 240, $last->endsAt);
        self::assertSame(22, $journey->rations());
        self::assertSame([$first, $last], $journey->hazardous());
        self::assertSame(4, $journey->travellers);
    }

    public function testADelayTakesAtMostTheStage(): void
    {
        $rules = $this->rules(hazardChance: 100, hazards: [new Hazard('flood', delayMinutes: 1_440)]);

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The journey takes more than 1000 stages: the route is too long or the transport too slow.');

        new Planner($rules)->plan(Route::of(new Leg('trail', 1_000)), $this->walker(), Pace::Normal, 'seed');
    }

    public function testAJourneyMayTakeAThousandStages(): void
    {
        $journey = new Planner($this->rules())->plan(Route::of(new Leg('trail', Leg::MAX_METRES)), $this->walker(), Pace::Normal, 'seed');

        self::assertCount(Planner::MAX_STAGES, $journey->stages);
    }

    public function testADelayLongerThanTheTravelLeavesTheGroupInPlace(): void
    {
        $rules = $this->rules(hazardChance: 50, hazards: [new Hazard('flood', delayMinutes: 1_440)]);

        $journey = new Planner($rules)->plan(Route::of(new Leg('trail', 100_000)), $this->walker(), Pace::Normal, 'seed');
        $flooded = $journey->stages[2];

        self::assertSame('flood', $flooded->hazard?->id);
        self::assertSame([600, 0, 0], [$flooded->delayMinutes, $flooded->travelMinutes, $flooded->metres]);
        self::assertSame(1_440, $flooded->endsAt - $flooded->startsAt);
    }

    public function testAHazardOnlyHappensOnItsTerrains(): void
    {
        $rules = $this->rules(hazardChance: 100, hazards: [new Hazard('mire', 1, ['swamp'], delayMinutes: 60)]);

        $journey = new Planner($rules)->plan(Route::of(new Leg('trail', 30_000)), $this->walker(), Pace::Normal, 'seed');

        self::assertSame([], $journey->hazardous());
    }

    public function testThePaceShiftsTheChanceOfAHazard(): void
    {
        $rules = $this->rules(hazardChance: 100, paces: [Pace::Slow->value => new PaceRule(100, 0, -100), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(100)], hazards: [new Hazard('storm')]);
        $planner = new Planner($rules);
        $route = Route::of(new Leg('trail', 30_000));

        self::assertSame([], $planner->plan($route, $this->walker(), Pace::Slow, 'seed')->hazardous());
        self::assertCount(3, $planner->plan($route, $this->walker(), Pace::Normal, 'seed')->hazardous());
    }

    public function testTheChanceOfAHazardIsAPercentage(): void
    {
        $rules = $this->rules(hazardChance: 50, hazards: [new Hazard('a')]);

        $journey = new Planner($rules)->plan(Route::of(new Leg('trail', 100_000)), $this->walker(), Pace::Normal, 'seed');

        self::assertSame(['-', '-', 'a', 'a', '-', 'a', '-', 'a', 'a', '-'], $this->hazards($journey));
        self::assertSame([0, 1, 2, 3, 4], array_keys($journey->hazardous()));
        self::assertSame([3, 4, 6, 8, 9], array_map(static fn (Stage $stage): int => $stage->number, $journey->hazardous()));
    }

    public function testTheSeedReplaysTheJourney(): void
    {
        $route = Route::of(new Leg('road', 30_000), new Leg('forest', 40_000), new Leg('hills', 25_000), new Leg('swamp', 12_000));
        $planner = new Planner(StandardRules::rules());

        $journey = $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'monday-game', 3);

        self::assertSame([
            [1, 0, 31_333, 480, 0, null, 0, 3],
            [2, 31_333, 52_666, 480, 0, null, 0, 3],
            [3, 52_666, 65_999, 300, 180, 'lost-trail', 0, 3],
            [4, 65_999, 77_961, 300, 180, 'lost-trail', 0, 3],
            [5, 77_961, 95_853, 480, 0, null, 0, 3],
            [6, 95_853, 103_853, 300, 180, 'lost-trail', 0, 3],
            [7, 103_853, 107_000, 119, 180, 'lost-trail', 0, 3],
        ], array_map(static fn (Stage $stage): array => [$stage->number, $stage->from, $stage->to, $stage->travelMinutes, $stage->delayMinutes, $stage->hazard?->id, $stage->fatigue, $stage->rations], $journey->stages));
        self::assertEquals($journey, $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'monday-game', 3));
        self::assertSame([], $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'sunday-game', 3)->hazardous());
        self::assertSame(['standard', '1.0', 'monday-game'], [$journey->rulesId, $journey->rulesVersion, $journey->seed]);
        self::assertSame($route, $journey->route);
        self::assertSame('on-foot', $journey->transport->id);
    }

    public function testTheRulesAndTheirVersionArePartOfTheDraw(): void
    {
        $hazards = [new Hazard('a'), new Hazard('b')];
        $route = Route::of(new Leg('trail', 100_000));

        $first = new Planner($this->rules(hazardChance: 100, hazards: $hazards))->plan($route, $this->walker(), Pace::Normal, 'seed');
        $second = new Planner($this->rules(hazardChance: 100, hazards: $hazards, version: '2'))->plan($route, $this->walker(), Pace::Normal, 'seed');
        $other = new Planner($this->rules(hazardChance: 100, hazards: $hazards, id: 'other'))->plan($route, $this->walker(), Pace::Normal, 'seed');

        self::assertSame(['b', 'b', 'b', 'b', 'a', 'b', 'a', 'b', 'a', 'b'], $this->hazards($first));
        self::assertSame(['a', 'a', 'a', 'b', 'a', 'b', 'b', 'b', 'a', 'b'], $this->hazards($second));
        self::assertSame(['b', 'a', 'b', 'b', 'b', 'b', 'a', 'a', 'b', 'a'], $this->hazards($other));
    }

    public function testTheRestOfAJourneyIsPlannedFromWhereTheGroupStands(): void
    {
        $route = Route::of(new Leg('road', 30_000), new Leg('forest', 40_000), new Leg('hills', 25_000), new Leg('swamp', 12_000));
        $planner = new Planner(StandardRules::rules());
        $journey = $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'monday-game', 3, 500);

        $rest = $planner->continueFrom($journey, 2, Pace::Normal);

        self::assertSame(107_000 - 52_666, $rest->route->metres);
        self::assertSame($journey->stages[1]->endsAt, $rest->startsAt);
        self::assertSame(3, $rest->stages[0]->number);
        self::assertSame(3, $rest->travellers);
        self::assertSame('monday-game', $rest->seed);
        self::assertSame(
            array_map(static fn (Stage $stage): array => [$stage->number, $stage->metres, $stage->hazard?->id, $stage->startsAt], \array_slice($journey->stages, 2)),
            array_map(static fn (Stage $stage): array => [$stage->number, $stage->metres, $stage->hazard?->id, $stage->startsAt], $rest->stages),
        );
    }

    public function testTheRestOfAJourneyKeepsTheFatigueAndMayChangeTransport(): void
    {
        $rules = $this->rules(paces: [Pace::Slow->value => new PaceRule(100), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(100, 3)]);
        $planner = new Planner($rules);
        $journey = $planner->plan(Route::of(new Leg('trail', 30_000)), $this->walker(), Pace::Fast, 'seed');

        $rest = $planner->continueFrom($journey, 1, Pace::Slow, new Transport('rider', 2_000, ['trail' => 100]));

        self::assertSame(3, $rest->startFatigue);
        self::assertSame(3, $rest->stages[0]->fatigue);
        self::assertSame('rider', $rest->transport->id);
        self::assertSame([[0, 20_000]], $this->spans($rest));
        self::assertSame(Pace::Slow, $rest->stages[0]->pace);
    }

    public function testOnlyAStageBeforeTheArrivalMayBeContinued(): void
    {
        $planner = new Planner($this->rules());
        $journey = $planner->plan(Route::of(new Leg('trail', 15_000)), $this->walker(), Pace::Normal, 'seed');

        try {
            $planner->continueFrom($journey, 3, Pace::Normal);
            self::fail('A stage the journey does not have is refused.');
        } catch (InvalidTravel $invalidTravel) {
            self::assertSame('The journey has no stage 3.', $invalidTravel->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('The journey arrives at stage 2: nothing is left to plan.');
        $planner->continueFrom($journey, 2, Pace::Normal);
    }

    #[TestWith([0, 0, 0, 'The travellers of a journey is 1 to 1000, not 0.'])]
    #[TestWith([1_001, 0, 0, 'The travellers of a journey is 1 to 1000, not 1001.'])]
    #[TestWith([1, -1, 0, 'The fictional minute of a departure is 0 to 1000000000000000, not -1.'])]
    #[TestWith([1, 1_000_000_000_000_001, 0, 'The fictional minute of a departure is 0 to 1000000000000000, not 1000000000000001.'])]
    #[TestWith([1, 0, -1, 'The fatigue at a departure is 0 to 9, not -1.'])]
    #[TestWith([1, 0, 10, 'The fatigue at a departure is 0 to 9, not 10.'])]
    public function testThePlannerChecksTheStartingState(int $travellers, int $startsAt, int $fatigue, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Planner($this->rules())->plan(Route::of(new Leg('trail', 1_000)), $this->walker(), Pace::Normal, 'seed', $travellers, $startsAt, $fatigue);
    }

    public function testTheBoundsOfTheStartingStateAreAccepted(): void
    {
        $planner = new Planner($this->rules());
        $route = Route::of(new Leg('trail', 1_000));

        self::assertSame(1_000, $planner->plan($route, $this->walker(), Pace::Normal, 'seed', 1_000, Planner::MAX_MINUTE, 9)->travellers);
        self::assertSame(9, $planner->plan($route, $this->walker(), Pace::Normal, 'seed', 1, 0, 9)->startFatigue);
    }

    /**
     * Ten kilometres a day: 1 000 metres an hour for ten hours, no hazard, a ration a day, no slowdown from fatigue.
     *
     * @param array<string, PaceRule>|null $paces
     * @param list<Hazard>                 $hazards
     */
    private function rules(
        int $travelMinutes = 600,
        int $stageMinutes = 1_440,
        int $hazardChance = 0,
        ?array $paces = null,
        array $hazards = [],
        int $rationsPerTraveller = 1,
        int $fatiguePenalty = 0,
        string $id = 'test',
        string $version = '1',
    ): TravelRules {
        return new TravelRules(
            $id,
            $version,
            $travelMinutes,
            $stageMinutes,
            $hazardChance,
            $paces ?? [Pace::Slow->value => new PaceRule(100), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(100)],
            $hazards,
            $rationsPerTraveller,
            $fatiguePenalty,
        );
    }

    private function walker(): Transport
    {
        return new Transport('walker', 1_000, ['trail' => 100, 'hills' => 100]);
    }

    /**
     * @return list<array{int, int}>
     */
    private function spans(Journey $journey): array
    {
        return array_map(static fn (Stage $stage): array => [$stage->from, $stage->to], $journey->stages);
    }

    /**
     * @return list<string>
     */
    private function hazards(Journey $journey): array
    {
        return array_map(static fn (Stage $stage): string => $stage->hazard->id ?? '-', $journey->stages);
    }
}

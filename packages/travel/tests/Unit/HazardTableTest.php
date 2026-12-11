<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Hazard;
use Tilttek\Travel\HazardCell;
use Tilttek\Travel\HazardTable;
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

#[CoversClass(HazardCell::class)]
#[CoversClass(HazardTable::class)]
#[CoversClass(TravelRules::class)]
#[CoversClass(Planner::class)]
#[CoversClass(Journey::class)]
#[CoversClass(Stage::class)]
final class HazardTableTest extends TestCase
{
    /** The cells the marker of the weather table lands on, stage after stage, from calm with the seed "seed". */
    private const array WALK = ['calm', 'calm', 'unsettled', 'storm', 'storm', 'storm', 'unsettled', 'unsettled', 'calm', 'unsettled', 'unsettled'];

    public function testACellMovesByWeightInTheOrderGiven(): void
    {
        $cell = new HazardCell('calm', null, ['calm' => 3, 'unsettled' => 2, '7' => 1]);

        self::assertSame(['calm', null, 6], [$cell->id, $cell->hazard, $cell->totalWeight]);
        self::assertSame([['calm', 'unsettled', '7'], [3, 2, 1]], [$cell->targets, $cell->weights]);
        self::assertSame(['calm', 'calm', 'calm', 'unsettled', 'unsettled', '7'], array_map($cell->moveFor(...), range(1, 6)));
    }

    #[TestWith([0])]
    #[TestWith([7])]
    public function testARollIsWithinTheTotalWeight(int $roll): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The roll of a move is 1 to 6, not %d.', $roll));

        new HazardCell('calm', null, ['calm' => 3, 'storm' => 3])->moveFor($roll);
    }

    /**
     * @param array<array-key, int> $moves
     */
    #[TestWith(['Calm', null, ['calm' => 1], 'A cell is lowercase letters'])]
    #[TestWith(['calm', 'Storm', ['calm' => 1], 'A hazard is lowercase letters'])]
    #[TestWith(['calm', null, [], 'A cell moves to 1 to 20 cells, not 0.'])]
    #[TestWith(['calm', null, ['Calm' => 1], 'A cell is lowercase letters'])]
    #[TestWith(['calm', null, ['calm' => 0], 'The weight of a move is 1 to 1000, not 0.'])]
    #[TestWith(['calm', null, ['calm' => 1_001], 'The weight of a move is 1 to 1000, not 1001.'])]
    public function testACellOutOfShapeIsRefused(string $id, ?string $hazard, array $moves, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains($message);

        new HazardCell($id, $hazard, $moves);
    }

    public function testACellMovesToAtMostTwentyCells(): void
    {
        $moves = array_fill_keys(array_map(static fn (int $i): string => 'c'.$i, range(1, 20)), 1_000);

        self::assertSame(20_000, new HazardCell('c1', 'storm', $moves)->totalWeight);

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A cell moves to 1 to 20 cells, not 21.');

        new HazardCell('c1', null, [...$moves, 'c21' => 1]);
    }

    public function testATableHoldsItsCellsByIdentifier(): void
    {
        $table = $this->weather();

        self::assertSame('calm', $table->start);
        self::assertSame(['calm', 'unsettled', 'storm'], array_keys($table->cells));
        self::assertSame('storm', $table->cell('storm')->hazard);
        self::assertSame('7', new HazardTable('7', [new HazardCell('7', null, ['7' => 1])])->cell('7')->moveFor(1));
    }

    public function testATableRefusesAnUnknownCell(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The hazard table holds no cell "fog".');

        $this->weather()->cell('fog');
    }

    public function testATableStartsOnOneOfItsCells(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The hazard table holds no cell "fog".');

        new HazardTable('fog', [new HazardCell('calm', null, ['calm' => 1])]);
    }

    public function testATableHoldsEachCellOnce(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The hazard table holds the cell "calm" twice.');

        new HazardTable('calm', [new HazardCell('calm', null, ['calm' => 1]), new HazardCell('calm', null, ['calm' => 2])]);
    }

    public function testEveryMoveLeadsToACellOfTheTable(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The cell "calm" moves to "fog", which the table does not hold.');

        new HazardTable('calm', [new HazardCell('calm', null, ['calm' => 1, 'fog' => 1])]);
    }

    public function testATableHoldsOneToAHundredCells(): void
    {
        $cells = array_map(static fn (int $i): HazardCell => new HazardCell('c'.$i, null, ['c1' => 1]), range(1, 100));

        self::assertCount(100, new HazardTable('c1', $cells)->cells);

        try {
            new HazardTable('c1', []);
            self::fail('An empty table is refused.');
        } catch (InvalidTravel $invalidTravel) {
            self::assertSame('A hazard table holds 1 to 100 cells, not 0.', $invalidTravel->getMessage());
        }

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A hazard table holds 1 to 100 cells, not 101.');

        new HazardTable('c1', [...$cells, new HazardCell('c101', null, ['c1' => 1])]);
    }

    public function testTheCellsOfTheTableNameHazardsOfTheRules(): void
    {
        $rules = $this->rules($this->weather());

        self::assertSame('calm', $rules->table?->start);
        self::assertSame('storm', $rules->hazard('storm')?->id);
        self::assertNull($rules->hazard('fog'));

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The cell "storm" names the hazard "storm", which the rules do not hold.');

        $this->rules($this->weather(), hazards: [new Hazard('rain')]);
    }

    public function testTheMarkerWalksTheTableAndItsCellNamesTheHazard(): void
    {
        $journey = new Planner($this->rules($this->weather()))->plan($this->route(), $this->walker(), Pace::Normal, 'seed');

        self::assertSame('calm', $journey->startCell);
        self::assertSame(self::WALK, $this->cells($journey));
        self::assertSame($this->expectedHazards(self::WALK), $this->hazards($journey));
    }

    public function testTheWalkDoesNotDependOnThePaceOrTheRoute(): void
    {
        $planner = new Planner($this->rules($this->weather()));
        $fast = $planner->plan($this->route(), $this->walker(), Pace::Fast, 'seed');
        $hills = $planner->plan(Route::of(new Leg('hills', 100_000)), $this->walker(), Pace::Normal, 'seed');

        self::assertSame(self::WALK, $this->cells($fast));
        self::assertSame(self::WALK, $this->cells($hills));
    }

    public function testTheWalkStartsOnTheCellGiven(): void
    {
        $journey = new Planner($this->rules($this->weather()))->plan($this->route(), $this->walker(), Pace::Normal, 'seed', cell: 'storm');

        self::assertSame('storm', $journey->startCell);
        self::assertSame(['unsettled', 'unsettled', 'storm', 'storm', 'storm', 'storm', 'unsettled', 'unsettled', 'calm', 'unsettled', 'unsettled'], $this->cells($journey));
    }

    public function testTheMarkerMovesOnEveryStageStruckOrNot(): void
    {
        $rules = $this->rules($this->weather(), hazardChance: 0);

        $journey = new Planner($rules)->plan($this->route(), $this->walker(), Pace::Normal, 'seed');

        self::assertSame(\array_slice(self::WALK, 0, 10), $this->cells($journey));
        self::assertSame([], $journey->hazardous());
    }

    public function testTheHazardOfACellOnlyHappensOnItsTerrains(): void
    {
        $rules = $this->rules($this->weather(), hazards: [new Hazard('storm', terrains: ['hills'], delayMinutes: 60)]);

        $journey = new Planner($rules)->plan($this->route(), $this->walker(), Pace::Normal, 'seed');

        self::assertSame(\array_slice(self::WALK, 0, 10), $this->cells($journey));
        self::assertSame([], $journey->hazardous());
    }

    public function testTheRestOfAJourneyGoesOnFromTheCellReached(): void
    {
        $planner = new Planner($this->rules($this->weather()));
        $journey = $planner->plan($this->route(), $this->walker(), Pace::Normal, 'seed');

        $rest = $planner->continueFrom($journey, 4, Pace::Slow);

        self::assertSame(self::WALK[3], $rest->startCell);
        self::assertSame(\array_slice(self::WALK, 4), $this->cells($rest));
    }

    public function testACellIsRefusedUnlessTheTableHoldsIt(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('The hazard table holds no cell "fog".');

        new Planner($this->rules($this->weather()))->plan($this->route(), $this->walker(), Pace::Normal, 'seed', cell: 'fog');
    }

    public function testACellIsRefusedWithoutATable(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A cell is given, but the rules have no hazard table.');

        new Planner($this->rules(null))->plan($this->route(), $this->walker(), Pace::Normal, 'seed', cell: 'calm');
    }

    public function testRulesWithoutATableDrawAsBefore(): void
    {
        $route = Route::of(new Leg('road', 30_000), new Leg('forest', 40_000), new Leg('hills', 25_000), new Leg('swamp', 12_000));

        $journey = new Planner(StandardRules::rules())->plan($route, StandardRules::onFoot(), Pace::Normal, 'monday-game', 3);

        self::assertNull($journey->startCell);
        self::assertSame([null, null, null, null, null, null, null], array_map(static fn (Stage $stage): ?string => $stage->cell, $journey->stages));
        self::assertSame(['-', '-', 'lost-trail', 'lost-trail', '-', 'lost-trail', 'lost-trail'], $this->hazards($journey));
    }

    public function testAJourneyWithoutACellGoesOnFromTheStartOfANewTable(): void
    {
        $journey = new Planner($this->rules(null))->plan($this->route(), $this->walker(), Pace::Normal, 'seed');

        $rest = new Planner($this->rules($this->weather()))->continueFrom($journey, 4, Pace::Normal);

        self::assertSame('calm', $rest->startCell);
    }

    /**
     * @param list<string> $cells
     *
     * @return list<string>
     */
    private function expectedHazards(array $cells): array
    {
        return array_map(static fn (string $cell): string => 'storm' === $cell ? 'storm' : '-', $cells);
    }

    /**
     * Calm tends to last, unsettled weather to turn, and a storm to blow over into unsettled weather.
     */
    private function weather(): HazardTable
    {
        return new HazardTable('calm', [
            new HazardCell('calm', null, ['calm' => 4, 'unsettled' => 2]),
            new HazardCell('unsettled', null, ['calm' => 2, 'unsettled' => 2, 'storm' => 2]),
            new HazardCell('storm', 'storm', ['unsettled' => 3, 'storm' => 3]),
        ]);
    }

    /**
     * @param list<Hazard> $hazards
     */
    private function rules(?HazardTable $table, int $hazardChance = 100, ?array $hazards = null): TravelRules
    {
        return new TravelRules(
            'test',
            '1',
            600,
            1_440,
            $hazardChance,
            [Pace::Slow->value => new PaceRule(100), Pace::Normal->value => new PaceRule(100), Pace::Fast->value => new PaceRule(100)],
            $hazards ?? [new Hazard('storm', delayMinutes: 60)],
            1,
            0,
            $table,
        );
    }

    private function route(): Route
    {
        return Route::of(new Leg('trail', 100_000));
    }

    private function walker(): Transport
    {
        return new Transport('walker', 1_000, ['trail' => 100, 'hills' => 100]);
    }

    /**
     * @return list<?string>
     */
    private function cells(Journey $journey): array
    {
        return array_map(static fn (Stage $stage): ?string => $stage->cell, $journey->stages);
    }

    /**
     * @return list<string>
     */
    private function hazards(Journey $journey): array
    {
        return array_map(static fn (Stage $stage): string => $stage->hazard->id ?? '-', $journey->stages);
    }
}

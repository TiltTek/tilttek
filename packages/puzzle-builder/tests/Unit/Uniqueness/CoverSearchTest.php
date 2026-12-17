<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Tests\Unit\Uniqueness;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PuzzleBuilder\Exception\InvalidScenario;
use Tilttek\PuzzleBuilder\Uniqueness\CoverProblem;
use Tilttek\PuzzleBuilder\Uniqueness\CoverReport;
use Tilttek\PuzzleBuilder\Uniqueness\CoverSearch;
use Tilttek\PuzzleBuilder\Uniqueness\CoverWalk;
use Tilttek\PuzzleBuilder\Uniqueness\Outcome;
use Tilttek\PuzzleBuilder\Uniqueness\Placement;

#[CoversClass(CoverSearch::class)]
#[CoversClass(CoverWalk::class)]
#[CoversClass(CoverReport::class)]
#[CoversClass(CoverProblem::class)]
#[CoversClass(Placement::class)]
final class CoverSearchTest extends TestCase
{
    /**
     * Two rows of three cells, `a` on top, and every domino on them: three tilings.
     *
     * @param list<Placement> $more
     */
    private static function dominoes(array $more = []): CoverProblem
    {
        return new CoverProblem(['a1', 'a2', 'a3', 'b1', 'b2', 'b3'], [
            new Placement('h-a1', ['a1', 'a2'], 'domino'),
            new Placement('h-a2', ['a2', 'a3'], 'domino'),
            new Placement('h-b1', ['b1', 'b2'], 'domino'),
            new Placement('h-b2', ['b2', 'b3'], 'domino'),
            new Placement('v-1', ['a1', 'b1'], 'domino'),
            new Placement('v-2', ['a2', 'b2'], 'domino'),
            new Placement('v-3', ['a3', 'b3'], 'domino'),
            ...$more,
        ]);
    }

    public function testEveryTilingIsFoundUpToTheLimit(): void
    {
        $report = new CoverSearch()->search(self::dominoes(), 10);

        self::assertSame(Outcome::Ambiguous, $report->outcome);
        self::assertTrue($report->complete);
        self::assertSame([
            ['h-a1', 'h-b1', 'v-3'],
            ['h-a2', 'h-b2', 'v-1'],
            ['v-1', 'v-2', 'v-3'],
        ], $report->solutions);
        self::assertSame(9, $report->steps);
    }

    public function testASecondSolutionIsEnoughToCallTheBoardAmbiguous(): void
    {
        $report = new CoverSearch()->search(self::dominoes());

        self::assertSame(Outcome::Ambiguous, $report->outcome);
        self::assertFalse($report->complete);
        self::assertCount(2, $report->solutions);
    }

    public function testAClueThatLeavesOneTilingMakesTheBoardUnique(): void
    {
        $problem = self::dominoes();
        $report = new CoverSearch()->search($problem->with('h-a1'));

        self::assertSame(Outcome::Unique, $report->outcome);
        self::assertTrue($report->complete);
        self::assertSame([['h-a1', 'h-b1', 'v-3']], $report->solutions);
        self::assertSame([], $problem->forced);
        self::assertSame([0], $problem->with('h-a1')->forced);
        self::assertSame([0, 6], $problem->with('h-a1')->with('v-3')->forced);
    }

    public function testCopiesOfAPieceOnTheSameCellsAreOnePlacement(): void
    {
        $problem = self::dominoes([new Placement('h-a1-again', ['a2', 'a1'], 'domino')]);

        self::assertCount(7, $problem->placements);
        self::assertCount(3, new CoverSearch()->search($problem, 10)->solutions);
        self::assertSame([['h-a1', 'h-b1', 'v-3']], new CoverSearch()->search($problem->with('h-a1-again'))->solutions);
    }

    public function testTheKindOfAPieceIsNotMistakenForItsCells(): void
    {
        $cells = array_map(static fn (int $cell): string => 'c'.$cell, range(0, 12));

        // Read without a separator, "p" on the 13th cell and "p1" on the 3rd would be one placement.
        self::assertCount(2, new CoverProblem($cells, [new Placement('a', ['c12'], 'p'), new Placement('b', ['c2'], 'p1')])->placements);
    }

    public function testPiecesOfOtherKindsOnTheSameCellsAreTwoPlacements(): void
    {
        $problem = self::dominoes([new Placement('red-a1', ['a1', 'a2'], 'red')]);

        self::assertCount(8, $problem->placements);
        self::assertCount(4, new CoverSearch()->search($problem, 10)->solutions);
    }

    public function testEachCountedPieceIsUsedAsManyTimesAsItIsGiven(): void
    {
        $placements = [
            new Placement('d1', ['c1', 'c2'], 'domino'),
            new Placement('d2', ['c2', 'c3'], 'domino'),
            new Placement('d3', ['c3', 'c4'], 'domino'),
            new Placement('m1', ['c1'], 'mono'),
            new Placement('m2', ['c2'], 'mono'),
            new Placement('m3', ['c3'], 'mono'),
            new Placement('m4', ['c4'], 'mono'),
        ];
        $cells = ['c1', 'c2', 'c3', 'c4'];
        $search = new CoverSearch();

        self::assertSame(
            [['d1', 'm3', 'm4'], ['d2', 'm1', 'm4'], ['d3', 'm1', 'm2']],
            $search->search(new CoverProblem($cells, $placements, ['domino' => 1, 'mono' => 2]), 10)->solutions,
        );
        self::assertSame(
            [['d1', 'd3']],
            $search->search(new CoverProblem($cells, $placements, ['domino' => 2]), 10)->solutions,
        );
        self::assertSame(
            Outcome::Impossible,
            $search->search(new CoverProblem($cells, $placements, ['domino' => 3]), 10)->outcome,
        );
        self::assertSame(['domino' => 2], new CoverProblem($cells, $placements, ['domino' => 2])->pieces);
    }

    public function testAPieceWithoutACountIsLaidAnyNumberOfTimes(): void
    {
        $problem = new CoverProblem(['c1', 'c2', 'c3'], [
            new Placement('m1', ['c1']),
            new Placement('m2', ['c2']),
            new Placement('m3', ['c3']),
        ], ['unused' => 1]);

        self::assertSame(Outcome::Impossible, new CoverSearch()->search($problem)->outcome);
        self::assertSame(
            [['m1', 'm2', 'm3']],
            new CoverSearch()->search(new CoverProblem(['c1', 'c2', 'c3'], $problem->placements))->solutions,
        );
    }

    public function testABoardNoPlacementCoversIsImpossible(): void
    {
        $report = new CoverSearch()->search(new CoverProblem(['a1', 'a2'], [new Placement('m1', ['a1'])]));

        self::assertSame(Outcome::Impossible, $report->outcome);
        self::assertTrue($report->complete);
        self::assertSame([], $report->solutions);
        self::assertSame(1, $report->steps);
    }

    public function testCluesThatOverlapAreImpossible(): void
    {
        $report = new CoverSearch()->search(self::dominoes()->with('h-a1', 'v-1'));

        self::assertSame(Outcome::Impossible, $report->outcome);
        self::assertSame(0, $report->steps);
        self::assertSame(Outcome::Impossible, new CoverSearch()->search(self::dominoes()->with('h-a1', 'v-2'))->outcome);
    }

    public function testAClueOfACountedPieceUsedUpIsImpossible(): void
    {
        $problem = new CoverProblem(['c1', 'c2'], [
            new Placement('m1', ['c1'], 'mono'),
            new Placement('m2', ['c2'], 'mono'),
        ], ['mono' => 1]);

        self::assertSame(Outcome::Impossible, new CoverSearch()->search($problem->with('m1', 'm2'))->outcome);
    }

    public function testASearchOutOfStepsIsUndecided(): void
    {
        $report = new CoverSearch(1)->search(self::dominoes());

        self::assertSame(Outcome::Undecided, $report->outcome);
        self::assertFalse($report->complete);
        self::assertSame([], $report->solutions);
        self::assertSame(1, $report->steps);
        self::assertSame(1, new CoverSearch(1)->maxSteps);
    }

    public function testASearchThatStopsAtItsFirstSolutionIsUndecided(): void
    {
        $report = new CoverSearch()->search(self::dominoes(), 1);

        self::assertSame(Outcome::Undecided, $report->outcome);
        self::assertCount(1, $report->solutions);
    }

    public function testASearchWithJustEnoughStepsEnds(): void
    {
        self::assertSame(Outcome::Unique, new CoverSearch(3)->search(self::dominoes()->with('h-a1'))->outcome);
        self::assertSame(Outcome::Undecided, new CoverSearch(2)->search(self::dominoes()->with('h-a1'))->outcome);
        self::assertSame(100_000, new CoverSearch()->maxSteps);
    }

    public function testTheLongestSearchIsAllowed(): void
    {
        self::assertSame(CoverSearch::MAX_STEPS, new CoverSearch(CoverSearch::MAX_STEPS)->maxSteps);
        self::assertCount(3, new CoverSearch()->search(self::dominoes(), CoverSearch::MAX_SOLUTIONS)->solutions);
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function refusals(): iterable
    {
        yield 'no step' => [static fn (): CoverSearch => new CoverSearch(0), 'A search takes 1 to 10000000 steps.'];
        yield 'too many steps' => [static fn (): CoverSearch => new CoverSearch(CoverSearch::MAX_STEPS + 1), 'A search takes 1 to 10000000 steps.'];
        yield 'no solution sought' => [static fn (): CoverReport => new CoverSearch()->search(self::dominoes(), 0), 'A search stops after 1 to 1000 solutions.'];
        yield 'too many solutions sought' => [static fn (): CoverReport => new CoverSearch()->search(self::dominoes(), 1_001), 'A search stops after 1 to 1000 solutions.'];
        yield 'no cell' => [static fn (): CoverProblem => new CoverProblem([], []), 'A board holds 1 to 2000 cells.'];
        yield 'too many cells' => [static fn (): CoverProblem => new CoverProblem(array_map(strval(...), range(0, CoverProblem::MAX_CELLS)), []), 'A board holds 1 to 2000 cells.'];
        yield 'a cell twice' => [static fn (): CoverProblem => new CoverProblem(['a1', 'a1'], []), 'The cell "a1" is named twice.'];
        yield 'a cell without a name' => [static fn (): CoverProblem => new CoverProblem([''], []), 'The name of a cell holds 1 to 64 bytes.'];
        yield 'a placement twice' => [static fn (): CoverProblem => new CoverProblem(['a1', 'a2'], [new Placement('m', ['a1']), new Placement('m', ['a2'])]), 'The placement "m" is named twice.'];
        yield 'a cell off the board' => [static fn (): CoverProblem => new CoverProblem(['a1'], [new Placement('m', ['a1', 'z9'])]), 'The placement "m" covers "z9", which the board does not hold.'];
        yield 'a piece used no time' => [static fn (): CoverProblem => new CoverProblem(['a1'], [], ['mono' => 0]), 'A piece is used 1 to 1000 times.'];
        yield 'a piece used too many times' => [static fn (): CoverProblem => new CoverProblem(['a1'], [], ['mono' => CoverProblem::MAX_COPIES + 1]), 'A piece is used 1 to 1000 times.'];
        yield 'a counted piece without a name' => [static fn (): CoverProblem => new CoverProblem(['a1'], [], ['' => 1]), 'The name of a piece holds 1 to 64 bytes.'];
        yield 'an unknown clue' => [static fn (): CoverProblem => self::dominoes()->with('h-z9'), 'The board has no placement "h-z9".'];
        yield 'a clue twice' => [static fn (): CoverProblem => self::dominoes()->with('h-a1', 'h-a1'), 'The placement "h-a1" is given twice.'];
        yield 'a clue given again' => [static fn (): CoverProblem => self::dominoes()->with('h-a1')->with('h-a1'), 'The placement "h-a1" is given twice.'];
        yield 'a placement without a name' => [static fn (): Placement => new Placement('', ['a1']), 'The name of a placement holds 1 to 64 bytes.'];
        yield 'a placement with too long a name' => [static fn (): Placement => new Placement(str_repeat('p', 65), ['a1']), 'The name of a placement holds 1 to 64 bytes.'];
        yield 'a piece without a name' => [static fn (): Placement => new Placement('p', ['a1'], ''), 'The name of a piece holds 1 to 64 bytes.'];
        yield 'a placement without cells' => [static fn (): Placement => new Placement('p', []), 'The placement "p" covers 1 cell at least.'];
        yield 'a cell of a placement without a name' => [static fn (): Placement => new Placement('p', ['a1', '']), 'The name of a cell holds 1 to 64 bytes.'];
        yield 'a cell of a placement twice' => [static fn (): Placement => new Placement('p', ['a1', 'a1']), 'The placement "p" covers a cell twice.'];
    }

    /**
     * @param callable(): mixed $make
     */
    #[DataProvider('refusals')]
    public function testWhatIsOutOfBoundsIsRefused(callable $make, string $message): void
    {
        $this->expectException(InvalidScenario::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    public function testTheLargestBoardIsAllowed(): void
    {
        $cells = array_map(static fn (int $cell): string => 'c'.$cell, range(1, CoverProblem::MAX_CELLS));
        $problem = new CoverProblem($cells, [new Placement('all', $cells, 'board')], ['board' => CoverProblem::MAX_COPIES]);
        $named = new Placement(str_repeat('p', Placement::MAX_NAME), ['c1'], str_repeat('k', Placement::MAX_NAME));

        self::assertCount(CoverProblem::MAX_CELLS, $problem->cells);
        self::assertSame(1999, $problem->cells['c2000']);
        self::assertSame(['c1'], $named->cells);
        self::assertSame(str_repeat('k', 64), $named->piece);

        $placements = array_map(static fn (int $id): Placement => new Placement('p'.$id, ['c1']), range(1, CoverProblem::MAX_PLACEMENTS));
        self::assertCount(1, new CoverProblem(['c1'], $placements)->placements);
    }

    public function testTooManyPlacementsAreRefused(): void
    {
        $placement = new Placement('p', ['a1']);

        $this->expectException(InvalidScenario::class);
        $this->expectExceptionMessageIsOrContains('A board has 50000 placements at most.');

        new CoverProblem(['a1'], array_fill(0, CoverProblem::MAX_PLACEMENTS + 1, $placement));
    }
}

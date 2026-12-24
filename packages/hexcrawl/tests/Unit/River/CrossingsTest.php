<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\River;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Relief\Shoreline;
use Tilttek\Hexcrawl\River\Crossing;
use Tilttek\Hexcrawl\River\Crossings;
use Tilttek\Hexcrawl\River\River;
use Tilttek\Hexcrawl\Route\Route;

#[CoversClass(Crossings::class)]
#[CoversClass(Crossing::class)]
final class CrossingsTest extends TestCase
{
    private River $river;

    protected function setUp(): void
    {
        // A river down the column q = 2, from row 0 to the sea at row 4.
        $rows = [];
        for ($row = 0; $row < 5; ++$row) {
            // With odd rows pushed right, the column of q = 2 on row r is 2 + ⌊r / 2⌋.
            $rows[] = array_map(static fn (int $column): int => 2 + intdiv($row, 2) === $column ? 100 - 20 * $row : 200, range(0, 6));
        }

        $this->river = River::from(Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, $rows), 20), new Axial(2, 0));
    }

    public function testEachCrossingIsListedWithTheBridgesAlreadyWritten(): void
    {
        self::assertEquals([new Axial(2, 0), new Axial(2, 1), new Axial(2, 2), new Axial(2, 3), new Axial(2, 4)], $this->river->hexes);

        // West to east over the bridge at (2, 1), back west at (2, 3).
        $route = new Route([
            new Axial(1, 1), new Axial(2, 1), new Axial(3, 1), new Axial(3, 2), new Axial(2, 3), new Axial(1, 3),
        ]);
        $crossings = Crossings::of($route, $this->river, [new Axial(2, 1)]);

        self::assertEquals([new Crossing(new Axial(2, 1), 1, true), new Crossing(new Axial(2, 3), 4, false)], $crossings);
        self::assertEquals([new Crossing(new Axial(2, 3), 4, false)], Crossings::unprepared($route, $this->river, [new Axial(2, 1)]));
        self::assertCount(2, Crossings::unprepared($route, $this->river));
    }

    public function testALoopOnDryLandAddsNoCrossing(): void
    {
        $loop = new Route([
            new Axial(0, 1), new Axial(1, 1), new Axial(2, 1), new Axial(3, 1), new Axial(4, 0), new Axial(4, 1),
            new Axial(3, 2), new Axial(3, 1), new Axial(4, 0),
        ]);

        self::assertEquals([new Crossing(new Axial(2, 1), 2, false)], Crossings::of($loop, $this->river));
    }

    public function testFollowingTheRiverIsOneCrossingAndStartingOnItNone(): void
    {
        $along = new Route([new Axial(1, 1), new Axial(2, 1), new Axial(2, 2), new Axial(2, 3), new Axial(3, 3)]);
        $fromTheBank = new Route([new Axial(2, 1), new Axial(3, 1), new Axial(3, 2)]);

        self::assertEquals([new Crossing(new Axial(2, 1), 1, false)], Crossings::of($along, $this->river));
        self::assertSame([], Crossings::of($fromTheBank, $this->river));
    }
}

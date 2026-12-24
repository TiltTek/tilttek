<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Offset;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Relief\Octave;
use Tilttek\Hexcrawl\Relief\ReliefGenerator;
use Tilttek\Hexcrawl\Relief\ReliefSettings;

#[CoversClass(ReliefGenerator::class)]
final class ReliefGeneratorTest extends TestCase
{
    private const OffsetLayout LAYOUT = OffsetLayout::OddRows;

    public function testTheSameSettingsDrawTheSameRelief(): void
    {
        $settings = ReliefSettings::rugged('vale-of-ash', 12, 9, self::LAYOUT);

        self::assertSame(
            new ReliefGenerator()->generate($settings)->altitudes(),
            new ReliefGenerator()->generate(ReliefSettings::fromArray($settings->toArray()))->altitudes(),
        );
    }

    public function testAnotherSeedDrawsAnotherRelief(): void
    {
        self::assertNotSame(
            new ReliefGenerator()->generate(ReliefSettings::rugged('vale-of-ash', 12, 9, self::LAYOUT))->altitudes(),
            new ReliefGenerator()->generate(ReliefSettings::rugged('vale-of-oak', 12, 9, self::LAYOUT))->altitudes(),
        );
    }

    public function testTheReliefIsPinnedSoThatKeptSettingsDrawItAgain(): void
    {
        $map = new ReliefGenerator()->generate(new ReliefSettings('pinned', 4, 2, self::LAYOUT, [new Octave(1, 1000)], 50));

        self::assertSame([782, 450, 423, 341, 148, 338, 266, 303], $map->altitudes());
    }

    public function testEveryAltitudeLiesBetweenTheBaseAndTheSumOfTheAmplitudes(): void
    {
        $map = new ReliefGenerator()->generate(new ReliefSettings('bounds', 20, 20, self::LAYOUT, [new Octave(1, 3), new Octave(1, 1)], -20));

        self::assertCount(400, array_filter($map->altitudes(), static fn (int $altitude): bool => $altitude >= -20 && $altitude <= -16));
        self::assertContains(-20, $map->altitudes(), 'a map this large reaches the lowest value');
        self::assertContains(-16, $map->altitudes(), 'and the highest');
    }

    public function testAnOctaveOfNoAmplitudeAddsNothing(): void
    {
        $alone = new ReliefSettings('fold', 10, 10, self::LAYOUT, [new Octave(4, 500)]);
        $withFlat = new ReliefSettings('fold', 10, 10, self::LAYOUT, [new Octave(4, 500), new Octave(2, 0)]);

        self::assertSame(new ReliefGenerator()->generate($alone)->altitudes(), new ReliefGenerator()->generate($withFlat)->altitudes());
    }

    public function testChangingTheFineOctaveKeepsTheBroadOne(): void
    {
        $settings = ReliefSettings::broadRegions('kept', 16, 16, self::LAYOUT);
        $smooth = $settings->withOctave(1, new Octave(8, 0));
        $broadOnly = new ReliefSettings('kept', 16, 16, self::LAYOUT, [new Octave(32, 600)]);

        self::assertSame(new ReliefGenerator()->generate($broadOnly)->altitudes(), new ReliefGenerator()->generate($smooth)->altitudes());
    }

    public function testAnotherAmplitudeScalesTheHillsWhereTheyStand(): void
    {
        $high = $this->generate(new Octave(1, 999), 12)->altitudes();
        $low = $this->generate(new Octave(1, 99), 12)->altitudes();

        self::assertSame(array_map(static fn (int $height): int => intdiv($height, 10), $high), $low);
    }

    /**
     * The lattice point (x, y) of an octave has the same height whatever its wavelength: a map of wavelength 1 gives the
     * lattice, and a map of wavelength 2 interpolates it.
     */
    public function testHexagonsBetweenLatticePointsInterpolateThem(): void
    {
        $lattice = $this->generate(new Octave(1, 999), 6);
        $interpolated = $this->generate(new Octave(2, 999), 10);

        for ($x = 0; $x < 5; ++$x) {
            for ($y = 0; $y < 5; ++$y) {
                $a = $this->at($lattice, $x, $y);
                $b = $this->at($lattice, $x + 1, $y);
                $c = $this->at($lattice, $x, $y + 1);
                $d = $this->at($lattice, $x + 1, $y + 1);
                self::assertSame($a, $this->at($interpolated, 2 * $x, 2 * $y));
                self::assertSame(intdiv($a + $b + 1, 2), $this->at($interpolated, 2 * $x + 1, 2 * $y), 'halfway along a row, a half rounded up');
                self::assertSame(intdiv($a + $c + 1, 2), $this->at($interpolated, 2 * $x, 2 * $y + 1), 'halfway along a column');
                self::assertSame(intdiv($a + $b + $c + $d + 2, 4), $this->at($interpolated, 2 * $x + 1, 2 * $y + 1), 'in the middle');
            }
        }
    }

    public function testAQuarterOfTheWayWeighsTheNearerPointThreeTimes(): void
    {
        $lattice = $this->generate(new Octave(1, 999), 3);
        $interpolated = $this->generate(new Octave(4, 999), 5);
        $a = $this->at($lattice, 0, 0);
        $b = $this->at($lattice, 1, 0);
        $c = $this->at($lattice, 0, 1);
        $d = $this->at($lattice, 1, 1);

        self::assertSame(intdiv(2 * (3 * $a + $b) + 4, 8), $this->at($interpolated, 1, 0));
        self::assertSame(intdiv(2 * (9 * $a + 3 * $b + 3 * $c + $d) + 16, 32), $this->at($interpolated, 1, 1));
        self::assertSame(intdiv(2 * (3 * $a + 9 * $b + $c + 3 * $d) + 16, 32), $this->at($interpolated, 3, 1));
    }

    private function generate(Octave $octave, int $side): HeightMap
    {
        return new ReliefGenerator()->generate(new ReliefSettings('lattice', $side, $side, self::LAYOUT, [$octave]));
    }

    private function at(HeightMap $map, int $column, int $row): int
    {
        return $map->altitudeAt(new Offset($column, $row)->toAxial(self::LAYOUT));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\MapScale;
use Tilttek\Hexcrawl\Place\Spacing;

#[CoversClass(Spacing::class)]
final class SpacingTest extends TestCase
{
    public function testSixSanctuariesAreFarFromEachOther(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);
        $sites = Spacing::sites('vale-of-ash', $this->square(40), 6, 10_000, $scale);

        self::assertCount(6, $sites);
        foreach ($sites as $index => $site) {
            foreach (\array_slice($sites, $index + 1) as $other) {
                self::assertFalse($scale->isWithin($site, $other, 9_999));
            }
        }
    }

    public function testTheSitesOfASeedNeverChange(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);
        $sites = Spacing::sites('vale-of-ash', $this->square(12), 4, 4_000, $scale);

        self::assertSame(['2,7', '2,0', '5,2', '6,10'], array_map(static fn (Axial $hex): string => $hex->key(), $sites));
        self::assertEquals($sites, Spacing::sites('vale-of-ash', array_reverse($this->square(12)), 4, 4_000, $scale), 'the order of the candidates does not count');
        self::assertNotEquals($sites, Spacing::sites('vale-of-elm', $this->square(12), 4, 4_000, $scale));
    }

    public function testAMapTooSmallHoldsFewerSites(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);

        self::assertCount(1, Spacing::sites('vale-of-ash', $this->square(3), 6, 6_000, $scale));
        self::assertSame([], Spacing::sites('vale-of-ash', [], 6, 6_000, $scale));
    }

    public function testTheLeastDistanceIsIncluded(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);
        $pair = [new Axial(0, 0), new Axial(3, 0)];

        self::assertCount(2, Spacing::sites('a', $pair, 2, 3_000, $scale));
        self::assertCount(1, Spacing::sites('a', $pair, 2, 3_001, $scale));
        self::assertCount(1, Spacing::sites('a', [$pair[0], $pair[0]], 2, 1, $scale), 'a candidate given twice is one place');
    }

    public function testTheLargestValuesAreAllowed(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);
        $here = [new Axial(0, 0)];

        self::assertCount(1, Spacing::sites(str_repeat('a', 64), $here, 200, 1_000_000_000, $scale));
        self::assertCount(200, Spacing::sites('a', $this->square(15), 200, 1, $scale));
    }

    /**
     * @param list<Axial> $candidates
     */
    #[DataProvider('refusedPlacements')]
    public function testARefusedPlacement(string $seed, array $candidates, int $wanted, int $metres, string $message): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        Spacing::sites($seed, $candidates, $wanted, $metres, new MapScale(Orientation::Pointy, 1000));
    }

    /**
     * @return iterable<string, array{string, list<Axial>, int, int, string}>
     */
    public static function refusedPlacements(): iterable
    {
        yield 'no seed' => ['', [], 1, 1, 'The bytes of a seed must be from 1 to 64, 0 given.'];
        yield 'too long a seed' => [str_repeat('a', 65), [], 1, 1, 'The bytes of a seed'];
        yield 'too many candidates' => ['a', array_fill(0, 262_145, new Axial(0, 0)), 1, 1, 'The candidates of a placement must be from 0 to 262144, 262145 given.'];
        yield 'nothing wanted' => ['a', [], 0, 1, 'The places wanted must be from 1 to 200, 0 given.'];
        yield 'too much wanted' => ['a', [], 201, 1, 'The places wanted'];
        yield 'no distance' => ['a', [], 1, 0, 'The distance between two places must be from 1 to 1000000000, 0 given.'];
        yield 'too long a distance' => ['a', [], 1, 1_000_000_001, 'The distance between two places'];
        yield 'a far candidate' => ['a', [new Axial(1025, 0)], 1, 1, 'The q of a candidate'];
    }

    /**
     * @return list<Axial>
     */
    private function square(int $side): array
    {
        $hexes = [];
        foreach (range(0, $side - 1) as $row) {
            foreach (range(0, $side - 1) as $column) {
                $hexes[] = new Axial($column - intdiv($row, 2), $row);
            }
        }

        return $hexes;
    }
}

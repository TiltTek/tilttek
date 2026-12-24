<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\Belts;
use Tilttek\Hexcrawl\Relief\HeightMap;

#[CoversClass(Belts::class)]
final class BeltsTest extends TestCase
{
    public function testAPassKeepsTwoSummitsApart(): void
    {
        $belts = new Belts(HeightMap::fromRows(OffsetLayout::OddRows, [[700, 1600, 1100, 1600, 700]]), 'forest', ['alpine' => 800, 'rock' => 1400]);

        self::assertEquals([[new Axial(1, 0)], [new Axial(3, 0)]], $belts->regions('rock'));
        self::assertEquals([[new Axial(2, 0)]], $belts->regions('alpine'));
        self::assertEquals([[new Axial(0, 0)], [new Axial(4, 0)]], $belts->regions('forest'));
        self::assertSame('alpine', $belts->at(new Axial(2, 0)));
    }

    public function testABeltStartsAtItsAltitude(): void
    {
        $belts = new Belts(HeightMap::fromRows(OffsetLayout::OddRows, [[799, 800, 1399, 1400]]), 'forest', ['5' => 800, 'rock' => 1400]);

        self::assertSame(['forest', '5', '5', 'rock'], array_map($belts->at(...), $belts->map->hexes()));
        self::assertEquals([[new Axial(1, 0), new Axial(2, 0)]], $belts->regions('5'), 'a belt may be named by a number');
    }

    public function testABeltMayBeEmpty(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10]]);

        self::assertSame([], new Belts($map, 'forest', ['rock' => 1400])->regions('rock'));
        self::assertSame('forest', new Belts($map, 'forest', [])->at(new Axial(0, 0)));
    }

    /**
     * @param array<array-key, int> $from
     */
    #[DataProvider('refusedBelts')]
    public function testRefusedBelts(array $from, string $message): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Belts(HeightMap::fromRows(OffsetLayout::OddRows, [[10]]), 'forest', $from);
    }

    /**
     * @return iterable<string, array{array<array-key, int>, string}>
     */
    public static function refusedBelts(): iterable
    {
        yield 'as high' => [['alpine' => 800, 'rock' => 800], 'The belt "rock" starts at 800, not above the one before, at 800.'];
        yield 'lower' => [['alpine' => 800, 'rock' => 900, 'snow' => 850], 'The belt "snow" starts at 850, not above the one before, at 900.'];
        yield 'named twice' => [['alpine' => 800, 'forest' => 900], 'The belt "forest" is named twice.'];
    }

    public function testAnUnknownBeltIsRefused(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The map has no belt "snow".');

        new Belts(HeightMap::fromRows(OffsetLayout::OddRows, [[10]]), 'forest', ['rock' => 1400])->regions('snow');
    }
}

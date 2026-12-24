<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

#[CoversClass(Limits::class)]
final class LimitsTest extends TestCase
{
    #[DataProvider('farthestHexagons')]
    public function testAHexagonIsAtMostABoundFromZeroOnEachAxis(int $q, int $r, int $beyondQ, int $beyondR, string $axis): void
    {
        $hex = new Axial($q, $r);
        self::assertSame($hex, Limits::hex($hex, 'a place'));

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The %s of a place must be from -1024 to 1024,', $axis));

        Limits::hex(new Axial($beyondQ, $beyondR), 'a place');
    }

    /**
     * @return iterable<string, array{int, int, int, int, string}>
     */
    public static function farthestHexagons(): iterable
    {
        yield 'q' => [1024, 0, 1025, -1, 'q'];
        yield 'negative q' => [-1024, 0, -1025, 1, 'q'];
        yield 'r' => [0, 1024, -1, 1025, 'r'];
        yield 'negative r' => [0, -1024, 1, -1025, 'r'];
        yield 's' => [-1024, 0, -1000, -25, 's'];
        yield 'negative s' => [512, 512, 1000, 25, 's'];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\Relays;

#[CoversClass(Relays::class)]
final class RelaysTest extends TestCase
{
    public function testAHamletBelongsToTheNearestRelay(): void
    {
        $hamlet = new Axial(5, 0);

        self::assertSame([0], Relays::nearest([$hamlet], [new Axial(0, 0), new Axial(12, 0)]));
        self::assertSame([1], Relays::nearest([$hamlet], [new Axial(0, 0), new Axial(8, 0)]));
    }

    public function testTheNearestIsAsTheCrowFlies(): void
    {
        // Both relays are two steps away; across a corner is the shorter flight.
        self::assertSame([1], Relays::nearest([new Axial(0, 0)], [new Axial(2, 0), new Axial(1, 1)]));
    }

    public function testEachHamletHasItsRelayAndTheFirstWinsATie(): void
    {
        $relays = [new Axial(0, 0), new Axial(4, 0), new Axial(0, 4)];

        self::assertSame([0, 1, 2, 0], Relays::nearest([new Axial(2, 0), new Axial(4, 0), new Axial(0, 3), new Axial(-9, 0)], $relays));
        self::assertSame([], Relays::nearest([], $relays));
    }

    public function testThereAreAtMostAThousandPlaces(): void
    {
        $places = array_map(static fn (int $q): Axial => new Axial($q, 0), range(1, 1000));

        self::assertSame([0], \array_slice(Relays::nearest($places, [new Axial(0, 0)]), 999));
        self::assertSame([999], Relays::nearest([new Axial(1001, 0)], $places));
    }

    /**
     * @param list<Axial> $hamlets
     * @param list<Axial> $relays
     */
    #[DataProvider('refusedPlaces')]
    public function testRefusedPlaces(array $hamlets, array $relays, string $message): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        Relays::nearest($hamlets, $relays);
    }

    /**
     * @return iterable<string, array{list<Axial>, list<Axial>, string}>
     */
    public static function refusedPlaces(): iterable
    {
        $here = new Axial(0, 0);
        yield 'no relay' => [[$here], [], 'The relays of a map must be from 1 to 1000, 0 given.'];
        yield 'too many relays' => [[$here], array_fill(0, 1001, $here), 'The relays of a map'];
        yield 'too many hamlets' => [array_fill(0, 1001, $here), [$here], 'The hamlets of a map must be from 0 to 1000, 1001 given.'];
        yield 'a far relay' => [[], [$here, new Axial(1025, 0)], 'The q of a relay'];
        yield 'a far hamlet' => [[new Axial(0, 1025)], [$here], 'The r of a hamlet'];
    }
}

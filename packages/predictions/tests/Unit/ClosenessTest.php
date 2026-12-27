<?php

declare(strict_types=1);

namespace Tilttek\Predictions\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Predictions\Closeness;

#[CoversClass(Closeness::class)]
final class ClosenessTest extends TestCase
{
    public function testThePointsFallEvenlyWithTheGap(): void
    {
        $points = static fn (int $maximum, int $margin): array => array_map(static fn (int $gap): int => Closeness::points($maximum, $margin, $gap), range(0, $margin + 1));

        self::assertSame([100, 75, 50, 25, 0, 0], $points(100, 4));
        self::assertSame([10, 7, 3, 0, 0], $points(10, 3));
        self::assertSame([5, 3, 0, 0], $points(5, 2), 'half a point is rounded up');
        self::assertSame([7, 0, 0], $points(7, 1), 'a margin of 1 pays the right number only');
        self::assertSame([1, 1, 1, 0, 0, 0], $points(1, 4));
        self::assertSame(500_000, Closeness::points(1_000_000, 1_000_000_000, 500_000_000));
    }
}

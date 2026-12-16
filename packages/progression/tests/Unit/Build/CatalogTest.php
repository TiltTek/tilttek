<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Build;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\Build\Build;
use Tilttek\Progression\Build\Catalog;
use Tilttek\Progression\Build\Purchase;
use Tilttek\Progression\Exception\InvalidProgression;

#[CoversClass(Purchase::class)]
#[CoversClass(Catalog::class)]
#[CoversClass(Build::class)]
final class CatalogTest extends TestCase
{
    public static function catalog(bool $refunds = false): Catalog
    {
        return Catalog::of(
            'larp',
            $refunds,
            new Purchase('herbs', 2),
            new Purchase('sword', 3, 3),
            new Purchase('healing', 5, 2, ['herbs']),
            new Purchase('duel', 4, 1, ['sword', 'herbs']),
            new Purchase('charm', 0),
        );
    }

    public function testACatalogKeepsItsPurchasesInOrder(): void
    {
        $catalog = self::catalog(true);

        self::assertSame('larp', $catalog->track);
        self::assertTrue($catalog->refunds);
        self::assertFalse(self::catalog()->refunds);
        self::assertSame(['herbs', 'sword', 'healing', 'duel', 'charm'], array_map(static fn (Purchase $purchase): string => $purchase->name, $catalog->purchases()));
        self::assertTrue($catalog->has('duel'));
        self::assertFalse($catalog->has('magic'));
        self::assertSame(['sword', 'herbs'], $catalog->purchase('duel')->requires);
        self::assertSame(3, $catalog->purchase('sword')->maxRanks);
        self::assertSame(1, $catalog->purchase('herbs')->maxRanks);
        self::assertSame(3, $catalog->purchase('sword')->cost);
    }

    public function testAnUnknownPurchaseIsRefused(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('The catalog of "larp" declares no purchase "magic".');

        self::catalog()->purchase('magic');
    }

    public function testTheBoundsArekept(): void
    {
        $purchase = new Purchase('a', Purchase::MAX_COST, Purchase::MAX_RANKS, array_map(static fn (int $index): string => 'r'.$index, range(1, Purchase::MAX_REQUIRES)));

        self::assertCount(Purchase::MAX_REQUIRES, $purchase->requires);
        self::assertCount(Catalog::MAX_PURCHASES, Catalog::of('t', false, ...array_map(static fn (int $index): Purchase => new Purchase('p'.$index, 0), range(1, Catalog::MAX_PURCHASES)))->purchases());
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refusals(): iterable
    {
        yield 'name' => [static fn (): Purchase => new Purchase('Sword', 1), 'is not a purchase name'];
        yield 'negative cost' => [static fn (): Purchase => new Purchase('a', -1), 'The cost of purchase "a" is 0 to 1000000.'];
        yield 'high cost' => [static fn (): Purchase => new Purchase('a', Purchase::MAX_COST + 1), 'The cost of purchase "a"'];
        yield 'no rank' => [static fn (): Purchase => new Purchase('a', 1, 0), 'Purchase "a" has 1 to 100 ranks.'];
        yield 'too many ranks' => [static fn (): Purchase => new Purchase('a', 1, Purchase::MAX_RANKS + 1), 'Purchase "a" has 1 to 100 ranks.'];
        yield 'requirement twice' => [static fn (): Purchase => new Purchase('a', 1, 1, ['b', 'b']), 'Purchase "a" requires 20 other purchases at most, each once.'];
        yield 'too many requirements' => [static fn (): Purchase => new Purchase('a', 1, 1, array_map(static fn (int $index): string => 'r'.$index, range(0, Purchase::MAX_REQUIRES))), 'requires 20 other purchases'];
        yield 'bad requirement' => [static fn (): Purchase => new Purchase('a', 1, 1, ['B']), 'is not a purchase name'];
        yield 'track' => [static fn (): Catalog => Catalog::of('Larp', false, new Purchase('a', 1)), 'is not a track name'];
        yield 'empty' => [static fn (): Catalog => Catalog::of('larp', false), 'A catalog holds 1 to 500 purchases.'];
        yield 'too many' => [static fn (): Catalog => Catalog::of('larp', false, ...array_map(static fn (int $index): Purchase => new Purchase('p'.$index, 0), range(0, Catalog::MAX_PURCHASES))), 'A catalog holds 1 to 500 purchases.'];
        yield 'twice' => [static fn (): Catalog => Catalog::of('larp', false, new Purchase('a', 1), new Purchase('a', 2)), 'The catalog of "larp" declares purchase "a" twice.'];
        yield 'requirement after' => [static fn (): Catalog => Catalog::of('larp', false, new Purchase('a', 1, 1, ['b']), new Purchase('b', 1)), 'Purchase "a" requires "b", which the catalog of "larp" does not declare before it.'];
        yield 'itself' => [static fn (): Catalog => Catalog::of('larp', false, new Purchase('a', 1, 1, ['a'])), 'Purchase "a" requires "a"'];
        yield 'build name' => [static fn (): Build => Build::empty()->with('A', 1), 'is not a purchase name'];
        yield 'negative rank' => [static fn (): Build => Build::empty()->with('a', -1), 'A build holds 0 to 100 ranks of purchase "a".'];
        yield 'high rank' => [static fn (): Build => Build::of(['a' => Purchase::MAX_RANKS + 1]), 'A build holds 0 to 100 ranks'];
        yield 'big build' => [static fn (): Build => Build::of(array_fill_keys(array_map(static fn (int $index): string => 'p'.$index, range(0, Catalog::MAX_PURCHASES)), 1)), 'A build holds 500 purchases at most.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refusals')]
    public function testAValueOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testABuildKeepsItsRanksSortedAndCosts(): void
    {
        $build = Build::empty()->with('sword', 2)->with('herbs', 1)->with('magic', 4)->with('charm', 0);

        self::assertSame(['herbs' => 1, 'magic' => 4, 'sword' => 2], $build->ranks);
        self::assertSame(2, $build->rank('sword'));
        self::assertSame(0, $build->rank('duel'));
        self::assertSame(8, $build->cost(self::catalog()));
        self::assertSame(['herbs' => 1, 'magic' => 4], $build->with('sword', 0)->ranks);
        self::assertSame(['herbs' => 1, 'magic' => 4, 'sword' => 3], $build->with('sword', 3)->ranks);
        self::assertEquals($build, Build::of(['sword' => 2, 'magic' => 4, 'herbs' => 1]));
        self::assertSame([], Build::empty()->ranks);
        self::assertSame(Purchase::MAX_RANKS, Build::of(['a' => Purchase::MAX_RANKS])->rank('a'));
        self::assertCount(Catalog::MAX_PURCHASES, Build::of(array_fill_keys(array_map(static fn (int $index): string => 'p'.$index, range(1, Catalog::MAX_PURCHASES)), 1))->ranks);
    }
}

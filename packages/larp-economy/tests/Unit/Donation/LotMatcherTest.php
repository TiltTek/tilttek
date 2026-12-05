<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit\Donation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\LarpEconomy\Donation\Allocation;
use Tilttek\LarpEconomy\Donation\LotMatch;
use Tilttek\LarpEconomy\Donation\LotMatcher;
use Tilttek\LarpEconomy\Donation\Pledge;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

#[CoversClass(LotMatcher::class)]
#[CoversClass(LotMatch::class)]
#[CoversClass(Allocation::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class LotMatcherTest extends TestCase
{
    public function testSixRibbonsAreTheTwoBagsOfThreeNotTheBagOfFour(): void
    {
        $match = new LotMatcher()->match(
            6,
            PledgeTest::pledge('four', 4, at: '2027-07-01T10:00:00+00:00'),
            PledgeTest::pledge('three-a', 3, at: '2027-07-02T10:00:00+00:00'),
            PledgeTest::pledge('three-b', 3, at: '2027-07-03T10:00:00+00:00'),
        );

        self::assertEquals(new LotMatch(6, [new Allocation('three-a', 3), new Allocation('three-b', 3)]), $match);
        self::assertSame(2, $match?->pledges());
        self::assertSame(3, $match->unitsFrom('three-b'));
        self::assertSame(0, $match->unitsFrom('four'));
    }

    public function testWithOneBagOfThreeWithdrawnSixIsNotMadeEvenWithSeven(): void
    {
        self::assertNull(new LotMatcher()->match(6, PledgeTest::pledge('four', 4), PledgeTest::pledge('three', 3)));
    }

    public function testNoPledgeMakesNothing(): void
    {
        self::assertNull(new LotMatcher()->match(1));
    }

    public function testTheFewestPledgesComeFirst(): void
    {
        $match = new LotMatcher()->match(6, PledgeTest::pledge('one', 1, 5, at: '2027-07-01T10:00:00+00:00'), PledgeTest::pledge('six', 6, at: '2027-07-02T10:00:00+00:00'));

        self::assertEquals([new Allocation('six', 6)], $match?->allocations);
    }

    public function testTheOldestPledgeComesFirstThenTheMostIsTakenFromIt(): void
    {
        $match = new LotMatcher()->match(
            6,
            PledgeTest::pledge('newer', 2, 2, at: '2027-07-03T10:00:00+00:00'),
            PledgeTest::pledge('older', 2, 2, at: '2027-07-01T10:00:00+00:00'),
        );

        self::assertEquals([new Allocation('older', 4), new Allocation('newer', 2)], $match?->allocations);
    }

    public function testPledgesOfTheSameMomentAreOrderedByIdentifier(): void
    {
        $match = new LotMatcher()->match(3, PledgeTest::pledge('b', 3), PledgeTest::pledge('a', 3));

        self::assertEquals([new Allocation('a', 3)], $match?->allocations);
    }

    public function testADivisiblePledgeGivesAnyNumberOfUnits(): void
    {
        $match = new LotMatcher()->match(5, PledgeTest::pledge('box', 12, divisible: true));

        self::assertEquals([new Allocation('box', 5)], $match?->allocations);
        self::assertNull(new LotMatcher()->match(5, PledgeTest::pledge('box', 12)));
    }

    public function testTheLargestMatchIsFound(): void
    {
        $pledges = [];

        for ($i = 0; $i < LotMatcher::MAX_PLEDGES; ++$i) {
            $pledges[] = PledgeTest::pledge('p'.$i, 7 + $i % 13, 1000, at: \sprintf('2027-07-01T10:%02d:%02d+00:00', intdiv($i, 60), $i % 60));
        }

        $match = new LotMatcher()->match(10_000, ...$pledges);

        self::assertNotNull($match);
        self::assertSame(10_000, array_sum(array_map(static fn (Allocation $allocation): int => $allocation->units, $match->allocations)));
        self::assertSame(1, $match->pledges());
    }

    public function testTheMatchAgreesWithAnExhaustiveSearch(): void
    {
        $random = new Randomizer(new Xoshiro256StarStar(20261203));

        for ($case = 0; $case < 300; ++$case) {
            $pledges = [];

            for ($i = 0, $count = $random->getInt(0, 6); $i < $count; ++$i) {
                $pledges[] = PledgeTest::pledge('p'.$i, $random->getInt(1, 5), $random->getInt(1, 3), 0 === $random->getInt(0, 4), \sprintf('2027-07-0%dT10:00:00+00:00', $random->getInt(1, 3)));
            }

            $quantity = $random->getInt(1, 16);

            self::assertEquals(self::exhaustive($quantity, $pledges), new LotMatcher()->match($quantity, ...$pledges), \sprintf('Case %d, %d units.', $case, $quantity));
        }
    }

    public function testAQuantityIsOneToTenThousandUnits(): void
    {
        self::assertNotNull(new LotMatcher()->match(10_000, PledgeTest::pledge('box', 10_000)));

        foreach ([0, 10_001] as $quantity) {
            try {
                new LotMatcher()->match($quantity, PledgeTest::pledge());
                self::fail('The quantity was matched.');
            } catch (InvalidLarpEconomy $invalid) {
                self::assertSame(\sprintf('A match makes 1 to 10000 units; %d is not one.', $quantity), $invalid->getMessage());
            }
        }
    }

    public function testAMatchReadsAtMostTwoHundredPledges(): void
    {
        $pledges = array_map(static fn (int $i): Pledge => PledgeTest::pledge('p'.$i), range(0, 200));

        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A match reads at most 200 pledges; 201 are given.');

        new LotMatcher()->match(4, ...$pledges);
    }

    public function testAPledgeGivenTwiceIsRefused(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A match reads each pledge once; "p1" is given twice.');

        new LotMatcher()->match(4, PledgeTest::pledge(), PledgeTest::pledge());
    }

    /**
     * Every choice of lots, the fewest pledges, then the most taken from the oldest, then the next oldest.
     *
     * @param list<Pledge> $pledges
     */
    private static function exhaustive(int $quantity, array $pledges): ?LotMatch
    {
        usort($pledges, static fn (Pledge $a, Pledge $b): int => [$a->offeredAt, $a->id] <=> [$b->offeredAt, $b->id]);
        $best = null;

        foreach (self::choices($pledges) as $taken) {
            if (array_sum($taken) !== $quantity) {
                continue;
            }

            $key = [\count(array_filter($taken, static fn (int $units): bool => $units > 0)), array_map(static fn (int $units): int => -$units, $taken)];

            if (null === $best || $key < $best[0]) {
                $best = [$key, $taken];
            }
        }

        if (null === $best) {
            return null;
        }

        $allocations = [];

        foreach ($best[1] as $index => $units) {
            if ($units > 0) {
                $allocations[] = new Allocation($pledges[$index]->id, $units);
            }
        }

        return new LotMatch($quantity, $allocations);
    }

    /**
     * @param list<Pledge> $pledges
     *
     * @return iterable<list<int>>
     */
    private static function choices(array $pledges): iterable
    {
        if ([] === $pledges) {
            yield [];

            return;
        }

        $first = array_shift($pledges);
        $options = $first->divisible ? range(0, $first->units()) : array_map(static fn (int $lots): int => $lots * $first->lotSize, range(0, $first->lots));

        foreach ($options as $units) {
            foreach (self::choices($pledges) as $rest) {
                yield [$units, ...$rest];
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpEconomy\Coins;
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Denomination;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\Movement;

#[CoversClass(CoinSystem::class)]
#[CoversClass(Denomination::class)]
#[CoversClass(Coins::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class CoinSystemTest extends TestCase
{
    public static function system(): CoinSystem
    {
        return CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]]);
    }

    public function testTheCoinsAreOrderedFromTheLargest(): void
    {
        $system = new CoinSystem('crowns', new Denomination('copper', 1), new Denomination('gold', 100), new Denomination('silver', 10));

        self::assertSame(['gold', 'silver', 'copper'], array_map(static fn (Denomination $coin): string => $coin->code, $system->denominations));
        self::assertSame(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]], $system->toArray());
        self::assertSame('crowns', $system->currency);
    }

    public function testAnAmountIsSplitInTheFewestCoins(): void
    {
        self::assertSame(['gold' => 12, 'silver' => 3, 'copper' => 7], self::system()->split(1237)->toArray());
        self::assertSame(['gold' => 0, 'silver' => 0, 'copper' => 0], self::system()->split(0)->toArray());
        self::assertSame(['gold' => 0, 'silver' => 9, 'copper' => 9], self::system()->split(99)->toArray());
        self::assertSame(['gold' => intdiv(Movement::MAX_AMOUNT, 100), 'silver' => 0, 'copper' => 0], self::system()->split(Movement::MAX_AMOUNT)->toArray());
    }

    public function testASplitAmountIsWorthWhatItWasSplitFrom(): void
    {
        $system = self::system();

        foreach ([0, 1, 9, 10, 11, 99, 100, 101, 1237, 987_654_321] as $amount) {
            self::assertSame($amount, $system->value($system->split($amount)));
        }
    }

    public function testAHandfulIsWorthItsCoins(): void
    {
        self::assertSame(253, self::system()->value(new Coins(['copper' => 3, 'gold' => 2, 'silver' => 5])));
        self::assertSame(0, self::system()->value(new Coins([])));
        self::assertSame(Movement::MAX_AMOUNT, self::system()->value(new Coins(['gold' => intdiv(Movement::MAX_AMOUNT, 100)])));
        self::assertSame(Movement::MAX_AMOUNT, self::system()->value(new Coins(['gold' => intdiv(Movement::MAX_AMOUNT, 100) - 1, 'copper' => 100])));
    }

    public function testAHandfulWorthMoreThanTheLedgerMovesIsRefused(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A handful is worth at most 1000000000000000 base units.');

        self::system()->value(new Coins(['gold' => intdiv(Movement::MAX_AMOUNT, 100), 'copper' => 1]));
    }

    public function testAHandfulOfAnotherSystemIsRefused(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('The coin system has no coin "platinum".');

        self::system()->value(new Coins(['platinum' => 1]));
    }

    public function testAHandfulCountsItsCoins(): void
    {
        $coins = new Coins(['gold' => 2, 'silver' => 0]);

        self::assertSame(2, $coins->count('gold'));
        self::assertSame(0, $coins->count('silver'));
        self::assertSame(0, $coins->count('copper'));
    }

    public function testAHandfulHoldsNoNegativeCount(): void
    {
        new Coins(['silver' => 0]);

        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A handful holds no fewer than zero coins; it holds -1 "gold".');

        new Coins(['gold' => -1]);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function amountsOutOfRange(): iterable
    {
        yield 'below zero' => [-1];
        yield 'above the ledger' => [Movement::MAX_AMOUNT + 1];
    }

    #[DataProvider('amountsOutOfRange')]
    public function testAnAmountOutOfRangeIsNotSplit(int $amount): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('An amount of coins is 0 to 1000000000000000 base units; %d is not one.', $amount));

        self::system()->split($amount);
    }

    public function testASingleCoinWorthOneIsASystem(): void
    {
        $system = new CoinSystem('crowns', new Denomination('copper', 1));

        self::assertSame(['copper' => 42], $system->split(42)->toArray());
    }

    public function testTenCoinsAreASystem(): void
    {
        $coins = [];

        for ($i = 0; $i < 10; ++$i) {
            $coins[] = new Denomination('c'.$i, 2 ** $i);
        }

        self::assertCount(10, new CoinSystem('crowns', ...$coins)->denominations);
        self::assertSame(1_000_000_000, new Denomination('crown', 1_000_000_000)->value);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidSystems(): iterable
    {
        yield 'no coin' => [['currency' => 'crowns', 'coins' => []], 'A coin system has 1 to 10 coins; this one has 0.'];
        yield 'eleven coins' => [['currency' => 'crowns', 'coins' => array_combine(array_map(static fn (int $i): string => 'c'.$i, range(0, 10)), array_map(static fn (int $i): int => 2 ** $i, range(0, 10)))], 'A coin system has 1 to 10 coins; this one has 11.'];
        yield 'no coin worth one' => [['currency' => 'crowns', 'coins' => ['gold' => 20, 'silver' => 2]], 'The smallest coin is worth 1 base unit; "silver" is worth 2.'];
        yield 'not a multiple' => [['currency' => 'crowns', 'coins' => ['gold' => 25, 'silver' => 10, 'copper' => 1]], 'Each coin is a whole multiple of the next smaller one, a different value; "gold" (25) is not one of "silver" (10).'];
        yield 'the same value' => [['currency' => 'crowns', 'coins' => ['gold' => 10, 'silver' => 10, 'copper' => 1]], 'Each coin is a whole multiple of the next smaller one, a different value; "gold" (10) is not one of "silver" (10).'];
        yield 'a bad currency' => [['currency' => 'Crowns', 'coins' => ['copper' => 1]], '"Crowns" is not a currency code'];
        yield 'a bad code' => [['currency' => 'crowns', 'coins' => ['Gold' => 1]], '"Gold" is not a coin code: 1 to 32 lower-case letters, digits and "_", starting with a letter.'];
        yield 'a numeric code' => [['currency' => 'crowns', 'coins' => [1 => 1]], 'The coins of a system map each code to a whole value.'];
        yield 'a text value' => [['currency' => 'crowns', 'coins' => ['copper' => '1']], 'The coins of a system map each code to a whole value.'];
        yield 'a coin worth nothing' => [['currency' => 'crowns', 'coins' => ['copper' => 0]], 'A coin is worth 1 to 1000000000 base units; "copper" is worth 0.'];
        yield 'a coin worth too much' => [['currency' => 'crowns', 'coins' => ['gold' => 1_000_000_001, 'copper' => 1]], 'A coin is worth 1 to 1000000000 base units; "gold" is worth 1000000001.'];
        yield 'no currency' => [['coins' => ['copper' => 1]], 'A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.'];
        yield 'no coins' => [['currency' => 'crowns'], 'A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.'];
        yield 'coins not a map' => [['currency' => 'crowns', 'coins' => 'copper'], 'A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.'];
        yield 'a currency not a text' => [['currency' => 1, 'coins' => ['copper' => 1]], 'A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.'];
        yield 'an extra key' => [['currency' => 'crowns', 'coins' => ['copper' => 1], 'rate' => 1], 'A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.'];
    }

    /**
     * @param array<mixed> $system
     */
    #[DataProvider('invalidSystems')]
    public function testAnInvalidSystemIsRefused(array $system, string $message): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains($message);

        CoinSystem::fromArray($system);
    }

    public function testTwoCoinsOfOneNameAreRefused(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('Two coins are named "gold".');

        new CoinSystem('crowns', new Denomination('gold', 10), new Denomination('gold', 1));
    }

    public function testTheRefusalOfTheCurrencyIsKept(): void
    {
        try {
            new CoinSystem('Crowns', new Denomination('copper', 1));
            self::fail('The currency was accepted.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidPoints::class, $invalidLarpEconomy->getPrevious());
        }
    }

    public function testACoinCodeIsAtMostThirtyTwoCharacters(): void
    {
        self::assertSame(str_repeat('a', 32), new Denomination(str_repeat('a', 32), 1)->code);
        self::assertSame('a1_b', new Denomination('a1_b', 1)->code);

        $this->expectException(InvalidLarpEconomy::class);

        new Denomination(str_repeat('a', 33), 1);
    }

    public function testACoinCodeHasNoTrailingLine(): void
    {
        $this->expectException(InvalidLarpEconomy::class);

        new Denomination("gold\n", 1);
    }
}

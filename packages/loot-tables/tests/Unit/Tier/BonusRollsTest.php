<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit\Tier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootTable;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;
use Tilttek\LootTables\Tier\BonusRolls;
use Tilttek\LootTables\Tier\TierClimb;

#[CoversClass(BonusRolls::class)]
#[CoversClass(TierClimb::class)]
final class BonusRollsTest extends TestCase
{
    public function testEachSuccessRaisesTheTierByOne(): void
    {
        $tiers = $this->tiers();
        $climb = new BonusRolls(3, 6, 5)->climb($tiers, 2, [6, 2, 5]);

        self::assertSame($tiers, $climb->table);
        self::assertSame(2, $climb->initialFace);
        self::assertSame([6, 2, 5], $climb->bonusFaces);
        self::assertSame(2, $climb->successes);
        self::assertSame(4, $climb->finalFace);
        self::assertSame('Uncommon', $climb->initial()->name);
        self::assertSame('Epic', $climb->final()->name);
        self::assertSame(2, $climb->raised());
        self::assertSame(0, $climb->lost());
    }

    public function testNoSuccessKeepsTheTier(): void
    {
        $climb = new BonusRolls(2, 6, 5)->climb($this->tiers(), 1, [4, 1]);

        self::assertSame(0, $climb->successes);
        self::assertSame(1, $climb->finalFace);
        self::assertSame(0, $climb->raised());
    }

    public function testAGuaranteedBonus(): void
    {
        $bonus = new BonusRolls(1, 6, 1);

        self::assertTrue($bonus->succeeds(1));
        self::assertSame(1.0, $bonus->successChance());
        self::assertSame(3, $bonus->climb($this->tiers(), 2, [1])->finalFace);
        self::assertSame([0.0, 0.2, 0.2, 0.2, 0.4], $bonus->odds($this->tiers()));
    }

    public function testSuccessesFromTheLastTierAreLost(): void
    {
        $climb = new BonusRolls(3, 6, 5)->climb($this->tiers(), 5, [5, 6, 6]);

        self::assertSame(3, $climb->successes);
        self::assertSame(5, $climb->finalFace);
        self::assertSame('Legendary', $climb->final()->name);
        self::assertSame(0, $climb->raised());
        self::assertSame(3, $climb->lost());
    }

    public function testSuccessesPastTheLastTierAreLost(): void
    {
        $climb = new BonusRolls(3, 6, 5)->climb($this->tiers(), 4, [5, 6, 6]);

        self::assertSame(5, $climb->finalFace);
        self::assertSame(1, $climb->raised());
        self::assertSame(2, $climb->lost());
    }

    public function testNoBonusRoll(): void
    {
        $bonus = new BonusRolls(0, 6, 6);

        self::assertSame(3, $bonus->climb($this->tiers(), 3, [])->finalFace);
        self::assertSame([0.2, 0.2, 0.2, 0.2, 0.2], $bonus->odds($this->tiers()));
    }

    public function testTheSuccessOfABonusDie(): void
    {
        $bonus = new BonusRolls(1, 6, 5);

        self::assertFalse($bonus->succeeds(4));
        self::assertTrue($bonus->succeeds(5));
        self::assertTrue($bonus->succeeds(6));
        self::assertEqualsWithDelta(2 / 6, $bonus->successChance(), 1e-12);
        self::assertEqualsWithDelta(1 / 6, new BonusRolls(1, 6, 6)->successChance(), 1e-12);
    }

    public function testTheOddsOfEachTierBeforeRolling(): void
    {
        // Two d2 bonuses, each won on a 2: no success 1/4, one 1/2, two 1/4; a fair d3 tier to start.
        $odds = new BonusRolls(2, 2, 2)->odds(Loot::table('t', 3));

        self::assertCount(3, $odds);
        self::assertEqualsWithDelta(1 / 12, $odds[0], 1e-12);
        self::assertEqualsWithDelta(3 / 12, $odds[1], 1e-12);
        self::assertEqualsWithDelta(8 / 12, $odds[2], 1e-12);
        self::assertEqualsWithDelta(1.0, array_sum($odds), 1e-12);
    }

    public function testTheOddsOfManyRollsOnABigTable(): void
    {
        $odds = new BonusRolls(20, 1000, 500)->odds(Loot::table('big', 1000));

        self::assertCount(1000, $odds);
        self::assertEqualsWithDelta(1.0, array_sum($odds), 1e-9);
        self::assertEqualsWithDelta(0.001 * 0.499 ** 20, $odds[0], 1e-15);
    }

    /**
     * @return iterable<string, array{int, int, int, string}>
     */
    public static function refused(): iterable
    {
        yield 'fewer than no roll' => [-1, 6, 5, 'A table takes 0 to 20 bonus rolls; -1 are given.'];
        yield 'too many rolls' => [21, 6, 5, 'A table takes 0 to 20 bonus rolls; 21 are given.'];
        yield 'a die of one side' => [1, 1, 1, 'A bonus die has 2 to 1000 sides; 1 are given.'];
        yield 'a die too big' => [1, 1001, 1, 'A bonus die has 2 to 1000 sides; 1001 are given.'];
        yield 'a success on no face' => [1, 6, 0, 'A bonus roll of a d6 succeeds from a face of 1 to 6; 0 is given.'];
        yield 'a success past the die' => [1, 6, 7, 'A bonus roll of a d6 succeeds from a face of 1 to 6; 7 is given.'];
    }

    #[DataProvider('refused')]
    public function testBonusRollsItRefuses(int $count, int $sides, int $succeedsFrom, string $message): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains($message);

        new BonusRolls($count, $sides, $succeedsFrom);
    }

    public function testTheLimitsItTakes(): void
    {
        self::assertSame(20, new BonusRolls(20, 1000, 1000)->count);
        self::assertSame(2, new BonusRolls(0, 2, 2)->sides);
        self::assertSame(1, new BonusRolls(0, 2, 1)->succeedsFrom);
    }

    public function testAFaceTheTableDoesNotHave(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The table tiers is rolled with a d5; 6 is not one of its faces.');

        new BonusRolls(0, 6, 5)->climb($this->tiers(), 6, []);
    }

    public function testFewerBonusFacesThanRolls(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('2 bonus rolls are made; 1 faces are given.');

        new BonusRolls(2, 6, 5)->climb($this->tiers(), 1, [6]);
    }

    public function testABonusFaceUnder1(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A bonus die is a d6; 0 is not one of its faces.');

        new BonusRolls(1, 6, 5)->climb($this->tiers(), 1, [0]);
    }

    public function testABonusFacePastTheDie(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A bonus die is a d6; 7 is not one of its faces.');

        new BonusRolls(1, 6, 5)->climb($this->tiers(), 1, [7]);
    }

    public function testTheEdgesOfTheBonusDie(): void
    {
        $bonus = new BonusRolls(2, 6, 6);

        self::assertSame(2, $bonus->climb($this->tiers(), 1, [1, 6])->finalFace);
    }

    private function tiers(): LootTable
    {
        return LootTable::ofTexts('tiers', 'Tiers', ['Common', 'Uncommon', 'Rare', 'Epic', 'Legendary']);
    }
}

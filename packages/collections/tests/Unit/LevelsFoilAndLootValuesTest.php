<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Verb;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Holding;
use Tilttek\Collections\Item;
use Tilttek\Collections\ItemSet;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootRule;
use Tilttek\Collections\Pack;
use Tilttek\Collections\Reward;
use Tilttek\Collections\SetCompleted;
use Tilttek\Collections\SetCompletion;
use Tilttek\Collections\SetLevel;
use Tilttek\Collections\SetProgress;
use Tilttek\Collections\Source;
use Tilttek\Collections\Tests\Unit\Fixture\Kit;
use Tilttek\Collections\Texts;

/**
 * The values of the levels, the foil variant and the loot of the activity.
 */
#[CoversClass(ItemSet::class)]
#[CoversClass(SetLevel::class)]
#[CoversClass(Pack::class)]
#[CoversClass(LootRule::class)]
#[CoversClass(LootDrop::class)]
#[CoversClass(SetCompleted::class)]
#[CoversClass(SetCompletion::class)]
#[CoversClass(Copy::class)]
#[CoversClass(Holding::class)]
#[CoversClass(SetProgress::class)]
final class LevelsFoilAndLootValuesTest extends TestCase
{
    public function testASetIsRedoneAtUpToFiveLevelsFromOneOn(): void
    {
        $levels = array_map(static fn (int $number): SetLevel => new SetLevel($number), range(1, 5));
        $crew = new ItemSet('crew', Texts::of('Crew'), levels: $levels);

        self::assertSame($levels, $crew->levels);
        self::assertTrue($crew->isRedoable());
        self::assertFalse(new ItemSet('crew', Texts::of('Crew'))->isRedoable());
        self::assertSame(ItemSet::MAX_LEVELS, new SetLevel(5)->number);
        self::assertCount(20, new SetLevel(1, array_fill(0, 20, new Reward('points', 'xp')))->rewards);
        self::assertCount(20, new ItemSet('crew', Texts::of('Crew'), foilRewards: array_fill(0, 20, new Reward('points', 'xp')))->foilRewards);
        self::assertSame(1_000_000, new ItemSet('crew', Texts::of('Crew'), version: 1_000_000)->version);
        self::assertSame(1, new ItemSet(str_repeat('c', 52), Texts::of('Crew'), levels: [new SetLevel(1)])->levels[0]->number);
        self::assertSame([], new ItemSet(str_repeat('c', 64), Texts::of('Crew'))->levels);
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function wrongValues(): iterable
    {
        $reward = new Reward('points', 'xp');

        yield 'level 0' => [static fn (): SetLevel => new SetLevel(0), 'A set is redone at levels 1 to 5; 0 is not.'];
        yield 'level 6' => [static fn (): SetLevel => new SetLevel(6), 'A set is redone at levels 1 to 5; 6 is not.'];
        yield 'a level of too many rewards' => [static fn (): SetLevel => new SetLevel(2, array_fill(0, 21, $reward)), 'The level 2 declares at most 20 rewards.'];
        yield 'six levels' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), levels: [...array_map(static fn (int $n): SetLevel => new SetLevel($n), range(1, 5)), new SetLevel(5)]), 'The set "crew" is redone at 5 levels at most.'];
        yield 'levels from 2' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), levels: [new SetLevel(2)]), 'The levels of "crew" go from 1 on, one after the other.'];
        yield 'levels skipping one' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), levels: [new SetLevel(1), new SetLevel(3)]), 'The levels of "crew" go from 1 on, one after the other.'];
        yield 'too many foil rewards' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), foilRewards: array_fill(0, 21, $reward)), 'The set "crew" declares at most 20 rewards, and as many for its foil set.'];
        yield 'version 0' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), version: 0), 'The version of "crew" is 1 to 1000000; 0 is not.'];
        yield 'version too high' => [static fn (): ItemSet => new ItemSet('crew', Texts::of('Crew'), version: 1_000_001), 'The version of "crew" is 1 to 1000000; 1000001 is not.'];
        yield 'a redone code too long' => [static fn (): ItemSet => new ItemSet(str_repeat('c', 53), Texts::of('Crew'), levels: [new SetLevel(1)]), \sprintf('A set redone at levels has a code of at most 52 bytes; "%s" is longer.', str_repeat('c', 53))];
        yield 'a negative foil chance' => [static fn (): Pack => new Pack('p', Texts::of('P'), foilChance: -1), 'The foil chance of "p" is 0 to 10000 ten-thousandths; -1 is not.'];
        yield 'too high a foil chance' => [static fn (): Pack => new Pack('p', Texts::of('P'), foilChance: 10_001), 'The foil chance of "p" is 0 to 10000 ten-thousandths; 10001 is not.'];
        yield 'no chance of loot' => [static fn (): LootRule => new LootRule('quest.completed', 0), 'The chance of a drop on "quest.completed" is 1 to 10000 ten-thousandths; 0 is not.'];
        yield 'too high a chance of loot' => [static fn (): LootRule => new LootRule('quest.completed', 10_001), 'The chance of a drop on "quest.completed" is 1 to 10000 ten-thousandths; 10001 is not.'];
        yield 'loot from a wrong set' => [static fn (): LootRule => new LootRule('quest.completed', 1, ['Crew']), '"Crew" is not a set code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'];
        yield 'loot of a wrong weight' => [static fn (): LootRule => new LootRule('quest.completed', 1, [], ['common' => 0]), 'The weight of a rarity is 1 to 1000000; "common" weighs 0.'];
        yield 'a drop on a wrong day' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '12/12/2026', 'quest.completed', 'pirate', hash('sha256', 'a1'), 'c1', new DateTimeImmutable()), 'The day of a drop is written YYYY-MM-DD; "12/12/2026" is not.'];
        yield 'a drop on a day with more before' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), 'x2026-12-12', 'quest.completed', 'pirate', hash('sha256', 'a1'), 'c1', new DateTimeImmutable()), 'The day of a drop is written YYYY-MM-DD; "x2026-12-12" is not.'];
        yield 'a drop on a day with more after' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '2026-12-12x', 'quest.completed', 'pirate', hash('sha256', 'a1'), 'c1', new DateTimeImmutable()), 'The day of a drop is written YYYY-MM-DD; "2026-12-12x" is not.'];
        yield 'a drop on a day and a line' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), "2026-12-12\n", 'quest.completed', 'pirate', hash('sha256', 'a1'), 'c1', new DateTimeImmutable()), 'The day of a drop is written YYYY-MM-DD'];
        yield 'a seed with more before' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '2026-12-12', 'quest.completed', 'pirate', '0'.hash('sha256', 'a1'), 'c1', new DateTimeImmutable()), 'The seed of a drop is a SHA-256 in lower-case hexadecimal.'];
        yield 'a seed with more after' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '2026-12-12', 'quest.completed', 'pirate', hash('sha256', 'a1').'0', 'c1', new DateTimeImmutable()), 'The seed of a drop is a SHA-256 in lower-case hexadecimal.'];
        yield 'a seed and a line' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '2026-12-12', 'quest.completed', 'pirate', hash('sha256', 'a1')."\n", 'c1', new DateTimeImmutable()), 'The seed of a drop is a SHA-256 in lower-case hexadecimal.'];
        yield 'a drop of a wrong seed' => [static fn (): LootDrop => new LootDrop('a1', Kit::ref('member:1'), '2026-12-12', 'quest.completed', 'pirate', strtoupper(hash('sha256', 'a1')), 'c1', new DateTimeImmutable()), 'The seed of a drop is a SHA-256 in lower-case hexadecimal.'];
    }

    /**
     * @param callable(): mixed $make
     */
    #[DataProvider('wrongValues')]
    public function testAWrongValueIsRefused(callable $make, string $message): void
    {
        $this->expectException(InvalidCollection::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    public function testTheBoundsOfAFoilChanceAndOfALootChanceAreAccepted(): void
    {
        self::assertSame([0, 10_000], [new Pack('p', Texts::of('P'))->foilChance, new Pack('p', Texts::of('P'), foilChance: 10_000)->foilChance]);
        self::assertSame([1, 10_000], [new LootRule('quest.completed', 1)->chance, new LootRule('quest.completed', 10_000)->chance]);
    }

    public function testALootRuleMatchesTheVerbsOfItsPattern(): void
    {
        $rule = new LootRule('quest.*', 2_500, ['crew'], ['common' => 3]);

        self::assertTrue($rule->matches(Verb::fromString('quest.completed')));
        self::assertFalse($rule->matches(Verb::fromString('page.viewed')));
        self::assertSame(['quest.*', 0.25, ['crew'], ['common' => 3]], [$rule->verb->value, $rule->probability(), $rule->sets, $rule->weights]);

        $this->expectException(InvalidActivity::class);
        new LootRule('', 1);
    }

    public function testACompletionToldCarriesTheRewardsOfWhatWasCompleted(): void
    {
        $set = new ItemSet('crew', Texts::of('Crew'), rewards: [new Reward('points', 'xp')], foilRewards: [new Reward('badge', 'shiny')]);
        $at = new DateTimeImmutable('2026-12-12 12:00:00 UTC');

        self::assertSame($set->rewards, new SetCompleted($set, new SetCompletion('crew', Kit::ref('member:1'), $at))->rewards());
        self::assertSame($set->foilRewards, new SetCompleted($set, new SetCompletion('crew', Kit::ref('member:1'), $at, foil: true))->rewards());
        self::assertTrue(new SetCompletion('crew', Kit::ref('member:1'), $at, foil: true)->toArray()['foil']);
    }

    public function testAFoilCopyWritesItselfOutAndStaysFoilWhenItMoves(): void
    {
        $copy = new Copy('c1', 'pirate', Kit::ref('member:1'), Source::Loot, 'k', new DateTimeImmutable('2026-12-12 12:00:00 UTC'), foil: true);

        self::assertTrue($copy->toArray()['foil']);
        self::assertSame('loot', $copy->toArray()['source']);
        self::assertTrue($copy->movedTo(Kit::ref('member:2'))->foil);
    }

    public function testADropWritesItselfOut(): void
    {
        $seed = hash('sha256', 'a1');

        self::assertSame(
            ['activity' => 'a1', 'member' => 'member:1', 'day' => '2026-12-12', 'verb' => 'quest.completed', 'item' => 'pirate', 'seed' => $seed, 'copy' => 'c1', 'dropped_at' => '2026-12-12T12:00:00+00:00'],
            new LootDrop('a1', Kit::ref('member:1'), '2026-12-12', 'quest.completed', 'pirate', $seed, 'c1', new DateTimeImmutable('2026-12-12 12:00:00 UTC'))->toArray(),
        );
    }

    public function testTheDefaultsOfASetAHoldingAndAProgress(): void
    {
        $crew = new ItemSet('crew', Texts::of('Crew'));
        $item = new Item('pirate', Texts::of('Pirate'), 'rare');

        self::assertSame([1, [], []], [$crew->version, $crew->levels, $crew->foilRewards]);
        self::assertSame(0, new Holding($item, 2)->foils);
        self::assertFalse(new SetProgress($crew, [$item], [], true)->foilCompletedOnce);
    }
}

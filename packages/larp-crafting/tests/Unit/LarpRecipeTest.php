<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCrafting\CraftingWindow;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\LarpRecipe;
use Tilttek\LarpCrafting\SkillRequirement;
use Tilttek\LarpCrafting\Text;

#[CoversClass(LarpRecipe::class)]
#[CoversClass(SkillRequirement::class)]
#[CoversClass(CraftingWindow::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidLarpCrafting::class)]
final class LarpRecipeTest extends TestCase
{
    public function testARecipeWithoutRulesAsksForNothingAndIsCraftedOnTheField(): void
    {
        $rules = LarpRecipe::none('bread');

        self::assertSame('bread', $rules->recipe);
        self::assertSame([], $rules->skills);
        self::assertNull($rules->workshop);
        self::assertSame(0, $rules->minutes);
        self::assertSame(CraftingWindow::Field, $rules->window);
        self::assertFalse($rules->isTimed());
        self::assertEquals($rules, LarpRecipe::fromArray('bread', []));
    }

    public function testRulesAreReadFromTheirKeysAndWrittenBack(): void
    {
        $values = ['skills' => ['smithing' => 3, 'metallurgy' => 20], 'workshop' => 'forge', 'minutes' => 1440, 'window' => 'both'];
        $rules = LarpRecipe::fromArray('iron-sword', $values);

        self::assertEquals([new SkillRequirement('smithing', 3), new SkillRequirement('metallurgy', 20)], $rules->skills);
        self::assertSame('forge', $rules->workshop);
        self::assertSame(1440, $rules->minutes);
        self::assertSame(CraftingWindow::Both, $rules->window);
        self::assertTrue($rules->isTimed());
        self::assertSame($values, $rules->toArray());
        self::assertSame(['skills' => [], 'workshop' => null, 'minutes' => 1, 'window' => 'downtime'], LarpRecipe::fromArray('scroll', ['minutes' => 1, 'window' => 'downtime'])->toArray());
    }

    public function testEightSkillsAreTheMost(): void
    {
        $skills = array_map(static fn (int $i): SkillRequirement => new SkillRequirement('skill-'.$i), range(1, 8));
        self::assertCount(8, new LarpRecipe('many', $skills)->skills);

        $this->expectExceptionObject(InvalidLarpCrafting::because('The recipe "many" asks for at most 8 skills; it asks for 9.'));
        new LarpRecipe('many', [...$skills, new SkillRequirement('skill-9')]);
    }

    public function testASkillIsAskedOnce(): void
    {
        $this->expectExceptionObject(InvalidLarpCrafting::because('The recipe "twice" asks for the skill "smithing" twice.'));
        new LarpRecipe('twice', [new SkillRequirement('smithing'), new SkillRequirement('smithing', 2)]);
    }

    /**
     * @return iterable<string, array{int, ?string}>
     */
    public static function minutes(): iterable
    {
        yield 'none' => [0, null];
        yield 'a day' => [1440, null];
        yield 'below' => [-1, 'A repetition of the recipe "slow" takes 0 to 1440 minutes of game time; it takes -1.'];
        yield 'above' => [1441, 'A repetition of the recipe "slow" takes 0 to 1440 minutes of game time; it takes 1441.'];
    }

    #[DataProvider('minutes')]
    public function testARepetitionTakesUpToADay(int $minutes, ?string $refusal): void
    {
        if (null !== $refusal) {
            $this->expectExceptionObject(InvalidLarpCrafting::because($refusal));
        }

        self::assertSame($minutes, new LarpRecipe('slow', minutes: $minutes)->minutes);
    }

    /**
     * @return iterable<string, array{int, ?string}>
     */
    public static function levels(): iterable
    {
        yield 'first' => [1, null];
        yield 'last' => [20, null];
        yield 'zero' => [0, 'The level of the skill "smithing" is 1 to 20; it is 0.'];
        yield 'above' => [21, 'The level of the skill "smithing" is 1 to 20; it is 21.'];
    }

    #[DataProvider('levels')]
    public function testASkillIsAskedAtALevelOf1To20(int $level, ?string $refusal): void
    {
        if (null !== $refusal) {
            $this->expectExceptionObject(InvalidLarpCrafting::because($refusal));
        }

        self::assertSame($level, new SkillRequirement('smithing', $level)->level);
    }

    public function testASkillIsAskedAtLevel1WhenNoLevelIsGiven(): void
    {
        self::assertSame(1, new SkillRequirement('smithing')->level);
    }

    public function testCodesAreChecked(): void
    {
        foreach ([static fn (): LarpRecipe => new LarpRecipe('Bad'), static fn (): LarpRecipe => new LarpRecipe('ok', workshop: 'Forge'), static fn (): SkillRequirement => new SkillRequirement('bad skill')] as $make) {
            try {
                $make();
                self::fail('A code out of its shape is refused.');
            } catch (InvalidLarpCrafting $invalid) {
                self::assertStringStartsWith('The code of ', $invalid->getMessage());
            }
        }

        self::assertSame('The code of a workshop is 1 to 96 lowercase letters, digits, "_", "-" or single dots between them, starting with a letter; "Forge" is not.', $this->refusal(static fn (): LarpRecipe => new LarpRecipe('ok', workshop: 'Forge')));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function badRules(): iterable
    {
        yield 'skills not a map' => [['skills' => 'smithing']];
        yield 'skill level as text' => [['skills' => ['smithing' => '3']]];
        yield 'skill as number' => [['skills' => [3]]];
        yield 'workshop as number' => [['workshop' => 4]];
        yield 'minutes as text' => [['minutes' => '30']];
        yield 'unknown window' => [['window' => 'always']];
        yield 'window as number' => [['window' => 1]];
    }

    /**
     * @param array<mixed> $rules
     */
    #[DataProvider('badRules')]
    public function testRulesOutOfTheirShapeAreRefused(array $rules): void
    {
        $this->expectException(InvalidLarpCrafting::class);
        $this->expectExceptionMessageMatches('/^The (skills|rules) of the recipe "x" /');
        LarpRecipe::fromArray('x', $rules);
    }

    public function testAWindowAllowsItsMomentAndBothAllowsEither(): void
    {
        self::assertTrue(CraftingWindow::Field->allows(CraftingWindow::Field));
        self::assertFalse(CraftingWindow::Field->allows(CraftingWindow::Downtime));
        self::assertTrue(CraftingWindow::Downtime->allows(CraftingWindow::Downtime));
        self::assertFalse(CraftingWindow::Downtime->allows(CraftingWindow::Field));
        self::assertTrue(CraftingWindow::Both->allows(CraftingWindow::Field));
        self::assertTrue(CraftingWindow::Both->allows(CraftingWindow::Downtime));
    }

    public function testAKeyIsVisibleAsciiOf184CharactersAtMost(): void
    {
        self::assertSame(str_repeat('k', 184), Text::key(str_repeat('k', 184)));
        self::assertSame('!~', Text::key('!~'));

        foreach ([str_repeat('k', 185), '', 'a key', "k\n", 'clé'] as $key) {
            self::assertSame('The key of a craft is 1 to 184 visible ASCII characters, without spaces.', $this->refusal(static fn (): string => Text::key($key)));
        }
    }

    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (InvalidLarpCrafting $invalidLarpCrafting) {
            return $invalidLarpCrafting->getMessage();
        }

        self::fail('The call is refused.');
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCrafting\CraftingContext;
use Tilttek\LarpCrafting\CraftingWindow;
use Tilttek\LarpCrafting\Eligibility;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\LarpRecipe;
use Tilttek\LarpCrafting\SkillRequirement;
use Tilttek\LarpCrafting\Skills;

#[CoversClass(Eligibility::class)]
#[CoversClass(Skills::class)]
#[CoversClass(CraftingContext::class)]
final class EligibilityTest extends TestCase
{
    public function testSkillsAreReadFromTheCharacterSheet(): void
    {
        $skills = Skills::of(['smithing' => 3, 'alchemy' => 20]);

        self::assertSame(['smithing' => 3, 'alchemy' => 20], $skills->levels);
        self::assertSame(3, $skills->level('smithing'));
        self::assertSame(0, $skills->level('archery'));
        self::assertTrue($skills->meets(new SkillRequirement('smithing', 3)));
        self::assertFalse($skills->meets(new SkillRequirement('smithing', 4)));
        self::assertFalse(Skills::none()->meets(new SkillRequirement('smithing')));
        self::assertSame([], Skills::none()->levels);
    }

    public function testACharacterHas200SkillsAtMost(): void
    {
        $levels = [];

        for ($i = 0; $i < 200; ++$i) {
            $levels['skill-'.$i] = 1;
        }

        self::assertCount(200, Skills::of($levels)->levels);

        $this->expectExceptionObject(InvalidLarpCrafting::because('A character has at most 200 skills; 201 were given.'));
        Skills::of([...$levels, 'one-more' => 1]);
    }

    public function testSkillsOutOfTheirShapeAreRefused(): void
    {
        foreach ([['smithing' => '3'], [3], ['smithing' => 21]] as $levels) {
            try {
                Skills::of($levels);
                self::fail('Skills out of their shape are refused.');
            } catch (InvalidLarpCrafting $invalid) {
                self::assertMatchesRegularExpression('/^The (skills of a character are a map|level of the skill)/', $invalid->getMessage());
            }
        }
    }

    public function testAContextIsOnTheFieldOrBetweenGames(): void
    {
        self::assertSame(CraftingWindow::Field, CraftingContext::onField()->moment);
        self::assertNull(CraftingContext::onField()->workshop);
        self::assertSame('forge', CraftingContext::onField('forge')->workshop);
        self::assertSame(CraftingWindow::Downtime, CraftingContext::downtime('lab')->moment);
        self::assertSame('lab', CraftingContext::downtime('lab')->workshop);
        self::assertNull(CraftingContext::downtime()->workshop);

        $this->expectException(InvalidLarpCrafting::class);
        CraftingContext::downtime('Lab');
    }

    public function testACharacterWhoMeetsTheRulesIsEligible(): void
    {
        $rules = new LarpRecipe('iron-sword', [new SkillRequirement('smithing', 3)], 'forge');
        $eligibility = Eligibility::of($rules, Skills::of(['smithing' => 3]), CraftingContext::onField('forge'));

        self::assertTrue($eligibility->isEligible());
        self::assertSame([], $eligibility->reasons);
        self::assertTrue(Eligibility::of(LarpRecipe::none('bread'), Skills::none(), CraftingContext::onField('forge'))->isEligible());
    }

    public function testEveryReasonIsGivenInASentence(): void
    {
        $rules = new LarpRecipe('iron-sword', [new SkillRequirement('smithing', 3), new SkillRequirement('metallurgy'), new SkillRequirement('focus', 2)], 'forge');
        $eligibility = Eligibility::of($rules, Skills::of(['smithing' => 2, 'focus' => 5]), CraftingContext::downtime('lab'));

        self::assertFalse($eligibility->isEligible());
        self::assertSame([
            'The recipe "iron-sword" is crafted on the field, during a game.',
            'The recipe "iron-sword" is crafted at the workshop "forge".',
            'The recipe "iron-sword" asks for the skill "smithing" at level 3; the character has level 2.',
            'The recipe "iron-sword" asks for the skill "metallurgy" at level 1; the character has level 0.',
        ], $eligibility->reasons);
    }

    public function testADowntimeRecipeIsNotCraftedOnTheField(): void
    {
        $downtime = new LarpRecipe('scroll', window: CraftingWindow::Downtime);

        self::assertSame(['The recipe "scroll" is crafted between two games.'], Eligibility::of($downtime, Skills::none(), CraftingContext::onField())->reasons);
        self::assertTrue(Eligibility::of($downtime, Skills::none(), CraftingContext::downtime())->isEligible());
        self::assertSame(['The recipe "scroll" is crafted at the workshop "lab".'], Eligibility::of(new LarpRecipe('scroll', workshop: 'lab', window: CraftingWindow::Both), Skills::none(), CraftingContext::onField())->reasons);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Polyglot\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Polyglot\Exception\InvalidLanguage;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Script;
use Tilttek\Polyglot\Skill;

#[CoversClass(LanguageSkills::class)]
final class LanguageSkillsTest extends TestCase
{
    private Script $runes;

    private Language $dwarvish;

    protected function setUp(): void
    {
        $this->runes = new Script('runes', 'Runes');
        $this->dwarvish = new Language('dwarvish', 'Dwarvish', $this->runes);
    }

    public function testEachSkillIsMeasuredOnItsOwn(): void
    {
        $skills = LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 60)->with($this->dwarvish, Skill::Read, 0);

        self::assertSame(60, $skills->proficiency($this->dwarvish, Skill::Understand));
        self::assertSame(0, $skills->proficiency($this->dwarvish, Skill::Speak));
        self::assertSame(0, $skills->proficiency(new Language('elvish', 'Elvish'), Skill::Understand));
        self::assertSame(60, $skills->proficiency(new Language('dwarvish', 'Khuzdul'), Skill::Understand));
        self::assertFalse($skills->canSpeak($this->dwarvish));
        self::assertSame(0, LanguageSkills::none()->proficiency($this->dwarvish, Skill::Understand));
    }

    public function testASkillGivenAgainReplacesTheFirst(): void
    {
        $skills = LanguageSkills::none()->with($this->dwarvish, Skill::Speak, 80)->with($this->dwarvish, Skill::Speak, 20);

        self::assertSame(20, $skills->proficiency($this->dwarvish, Skill::Speak));
    }

    public function testWithAllGivesTheFourSkills(): void
    {
        $skills = LanguageSkills::none()->withAll($this->dwarvish, 100);

        foreach (Skill::cases() as $skill) {
            self::assertSame(100, $skills->proficiency($this->dwarvish, $skill));
        }

        self::assertTrue($skills->canSpeak($this->dwarvish));
    }

    #[TestWith([-1])]
    #[TestWith([101])]
    public function testAProficiencyIsZeroToOneHundred(int $proficiency): void
    {
        $this->expectExceptionObject(InvalidLanguage::because(\sprintf('A proficiency is 0 to 100, not %d.', $proficiency)));

        LanguageSkills::none()->with($this->dwarvish, Skill::Speak, $proficiency);
    }

    public function testTheBoundsOfAProficiencyAreKept(): void
    {
        $skills = LanguageSkills::none()->with($this->dwarvish, Skill::Speak, 1)->with($this->dwarvish, Skill::Read, 100);

        self::assertSame([1, 100], [$skills->proficiency($this->dwarvish, Skill::Speak), $skills->proficiency($this->dwarvish, Skill::Read)]);
        self::assertTrue($skills->canSpeak($this->dwarvish));
    }

    public function testWritingAsksForTheSkillAndTheScript(): void
    {
        $letters = new Script('letters', 'Letters');
        $writer = LanguageSkills::none()->with($this->dwarvish, Skill::Write, 1);

        self::assertFalse($writer->canWrite($this->dwarvish));
        self::assertTrue($writer->withScript($this->runes)->canWrite($this->dwarvish));
        self::assertFalse($writer->withScript($this->runes)->canWrite($this->dwarvish, $letters));
        self::assertTrue($writer->withScript($letters)->canWrite($this->dwarvish, $letters));
        self::assertFalse($writer->withScript($letters)->canWrite(new Language('dwarvish', 'Dwarvish')));
        self::assertFalse(LanguageSkills::none()->withScript($this->runes)->canWrite($this->dwarvish));
        self::assertFalse(LanguageSkills::none()->withAll($this->dwarvish, 100)->with($this->dwarvish, Skill::Write, 0)->withScript($this->runes)->canWrite($this->dwarvish));
    }

    public function testScriptsAreKnownByIdentifier(): void
    {
        $skills = LanguageSkills::none()->withScript($this->runes)->withScript(new Script('letters', 'Letters'))->withScript(new Script('runes', 'Futhark'));

        self::assertTrue($skills->knowsScript(new Script('runes', 'Old runes')));
        self::assertFalse($skills->knowsScript(new Script('tengwar', 'Tengwar')));
        self::assertSame(['runes', 'letters'], $skills->scriptIds());
        self::assertSame(['7'], LanguageSkills::none()->withScript(new Script('7', 'Seventh'))->scriptIds());
    }

    public function testTheLanguagesListedHaveASkillAboveZero(): void
    {
        $skills = LanguageSkills::none()
            ->with($this->dwarvish, Skill::Read, 10)
            ->with(new Language('elvish', 'Elvish'), Skill::Speak, 0)
            ->with(new Language('42', 'Forty-two'), Skill::Write, 5);

        self::assertSame(['dwarvish', '42'], $skills->languageIds());
        self::assertSame([], LanguageSkills::none()->languageIds());
    }

    public function testARelatedLanguageLendsUnderstandingAndReadingOnly(): void
    {
        $aquan = new Language('7', 'Aquan');
        $auran = new Language('auran', 'Auran');
        $ignan = new Language('ignan', 'Ignan')->relatedTo($aquan, 50)->relatedTo($auran, 30);
        $terran = new Language('terran', 'Terran')->relatedTo($ignan, 100);
        $skills = LanguageSkills::none()->withAll($aquan, 75)->with($auran, Skill::Understand, 100);

        self::assertSame(37, $skills->comprehension($ignan, Skill::Understand));
        self::assertSame(37, $skills->comprehension($ignan, Skill::Read));
        self::assertSame(0, $skills->comprehension($ignan, Skill::Speak));
        self::assertSame(0, $skills->comprehension($ignan, Skill::Write));
        self::assertSame(30, $skills->with($aquan, Skill::Understand, 10)->comprehension($ignan, Skill::Understand));
        self::assertSame(60, $skills->with($ignan, Skill::Understand, 60)->comprehension($ignan, Skill::Understand));
        self::assertSame(20, $skills->with($ignan, Skill::Speak, 20)->comprehension($ignan, Skill::Speak));
        self::assertSame(100, $skills->with($ignan, Skill::Read, 100)->comprehension($terran, Skill::Read));
        self::assertSame(0, $skills->comprehension($terran, Skill::Understand), 'Never through a third language.');
        self::assertSame(0, $skills->proficiency($ignan, Skill::Understand));
        self::assertFalse($skills->canSpeak($ignan));
    }

    public function testCombinedSkillsKeepTheHigherProficiency(): void
    {
        $elvish = new Language('elvish', 'Elvish');
        $tengwar = new Script('tengwar', 'Tengwar');
        $own = LanguageSkills::none()->with($this->dwarvish, Skill::Speak, 70)->with($this->dwarvish, Skill::Read, 10)->withScript($this->runes);
        $spell = LanguageSkills::none()->with($this->dwarvish, Skill::Speak, 30)->with($this->dwarvish, Skill::Read, 90)->with($elvish, Skill::Understand, 100)->withScript($tengwar);

        $combined = $own->combinedWith($spell);

        self::assertSame(70, $combined->proficiency($this->dwarvish, Skill::Speak));
        self::assertSame(90, $combined->proficiency($this->dwarvish, Skill::Read));
        self::assertSame(100, $combined->proficiency($elvish, Skill::Understand));
        self::assertTrue($combined->knowsScript($this->runes));
        self::assertTrue($combined->knowsScript($tengwar));
        self::assertSame(['runes', 'tengwar'], $combined->scriptIds());
        self::assertSame(70, $spell->combinedWith($own)->proficiency($this->dwarvish, Skill::Speak));
        self::assertSame(['tengwar', 'runes'], $spell->combinedWith($own)->scriptIds());
        self::assertSame(10, $own->proficiency($this->dwarvish, Skill::Read));
        self::assertSame(0, $own->combinedWith(LanguageSkills::none()->with($elvish, Skill::Write, 0))->proficiency($elvish, Skill::Write));
    }
}

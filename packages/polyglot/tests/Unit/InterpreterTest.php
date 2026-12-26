<?php

declare(strict_types=1);

namespace Tilttek\Polyglot\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Polyglot\Comprehension;
use Tilttek\Polyglot\GlyphObscurer;
use Tilttek\Polyglot\Interpreter;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Obscurer;
use Tilttek\Polyglot\Script;
use Tilttek\Polyglot\Skill;
use Tilttek\Polyglot\Understanding;

#[CoversClass(Interpreter::class)]
#[CoversClass(Comprehension::class)]
final class InterpreterTest extends TestCase
{
    /** The draws of the words of this sentence under the seed `letter-1`: 89 83 2 0 97 65 17 52 98. */
    private const string SENTENCE = 'The bridge falls at dawn, run to the hills';

    private Script $runes;

    private Language $dwarvish;

    private Language $common;

    protected function setUp(): void
    {
        $this->runes = new Script('runes', 'Runes', ['ᛗ' => 'm', 'ᛖ' => 'e', 'ᛚ' => 'l']);
        $this->dwarvish = new Language('dwarvish', 'Dwarvish', $this->runes);
        $this->common = new Language('common', 'Common', new Script('letters', 'Letters'));
    }

    public function testAFluentListenerGetsEveryWord(): void
    {
        $comprehension = $this->hear(100);

        self::assertSame(Understanding::Full, $comprehension->understanding);
        self::assertSame(self::SENTENCE, $comprehension->text);
        self::assertSame([$this->dwarvish, 100, false], [$comprehension->language, $comprehension->proficiency, $comprehension->translated]);
    }

    public function testAPartialListenerGetsTheWordsDrawnBelowTheirProficiency(): void
    {
        $half = $this->hear(50);

        self::assertSame(Understanding::Partial, $half->understanding);
        self::assertSame('••• •••••• falls at ••••, ••• to ••• •••••', $half->text);
        self::assertSame([$this->dwarvish, 50, false], [$half->language, $half->proficiency, $half->translated]);
        self::assertSame('••• •••••• ••••• at ••••, ••• •• ••• •••••', $this->hear(2)->text);
        self::assertSame('••• •••••• falls at ••••, ••• •• ••• •••••', $this->hear(3)->text);
        self::assertSame('The bridge falls at dawn, run to the •••••', $this->hear(98)->text);
        self::assertSame(Understanding::Partial, $this->hear(98)->understanding);
        self::assertSame(Understanding::Full, $this->hear(99)->understanding);
    }

    public function testAHigherProficiencyGetsEveryWordALowerOneGets(): void
    {
        $previous = explode(' ', $this->hear(0)->text);

        for ($proficiency = 1; $proficiency <= 100; ++$proficiency) {
            $words = explode(' ', $this->hear($proficiency)->text);

            foreach ($previous as $place => $word) {
                if (!str_contains($word, '•')) {
                    self::assertSame($word, $words[$place]);
                }
            }

            $previous = $words;
        }
    }

    public function testTheSameMessageGivesTheSameWordsAndAnotherSeedOthers(): void
    {
        $skills = LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 50);

        self::assertSame($this->hear(50)->text, new Interpreter()->understand(Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1'), $skills)->text);
        self::assertNotSame($this->hear(50)->text, new Interpreter()->understand(Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-2'), $skills)->text);
    }

    public function testAListenerWithoutTheLanguageGetsNothing(): void
    {
        $comprehension = $this->hear(0);

        self::assertSame(Understanding::None, $comprehension->understanding);
        self::assertSame('••• •••••• ••••• •• ••••, ••• •• ••• •••••', $comprehension->text);
        self::assertSame([$this->dwarvish, 0, false], [$comprehension->language, $comprehension->proficiency, $comprehension->translated]);
    }

    public function testWordsKeepTheirApostrophesHyphensMarksAndDigits(): void
    {
        $message = Message::spoken("L'épée-courte de 3 nains", $this->dwarvish, 'letter-1');

        self::assertSame('••••••••••••• •• • •••••', new Interpreter()->understand($message, LanguageSkills::none())->text);
    }

    public function testSymbolsAndEmojiAreObscuredLikeWords(): void
    {
        $message = Message::spoken("ⓇⓊⓃ 🔥🏰 10 € \u{E000}, 👩\u{200D}🚀!", $this->dwarvish, 'letter-1');

        $none = new Interpreter()->understand($message, LanguageSkills::none());
        self::assertSame(Understanding::None, $none->understanding);
        self::assertSame('••• •• •• • •, •••!', $none->text);

        $full = new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 100));
        self::assertSame(Understanding::Full, $full->understanding);
        self::assertSame($message->content, $full->text);
    }

    public function testSymbolsTakeNoPlaceInTheDrawOfTheWords(): void
    {
        $skills = LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 50);
        $understand = fn (string $content): Comprehension => new Interpreter()->understand(Message::spoken($content, $this->dwarvish, 'letter-1'), $skills);

        self::assertSame('• ••• • •••••• 🔥 falls 🏰 at •••• •', $understand('🔥 The 🔥 bridge 🔥 falls 🏰 at dawn 🔥')->text);
        self::assertSame($this->hear(50)->text, $understand(self::SENTENCE)->text);
    }

    public function testAMessageWhoseSymbolsAloneAreMissedIsNotFullyUnderstood(): void
    {
        $message = Message::spoken('Fire 🔥', $this->dwarvish, 'letter-2');
        $comprehension = new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 50));

        self::assertSame('Fire •', $comprehension->text);
        self::assertSame(Understanding::Partial, $comprehension->understanding);
    }

    public function testAWordAsLongAsAMessageIsKeptWhole(): void
    {
        $content = 'A'.str_repeat('-a', 32_767);
        $comprehension = new Interpreter()->understand(Message::spoken($content, $this->dwarvish, 'letter-1'), LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 100));

        self::assertSame(Understanding::Full, $comprehension->understanding);
        self::assertSame($content, $comprehension->text);
    }

    public function testAKnownWordIsShownToEveryoneAndLeavesTheOtherDrawsAsTheyAre(): void
    {
        $message = Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1')->withKnownWords('dawn', 'run to');

        $none = new Interpreter()->understand($message, LanguageSkills::none());
        self::assertSame('••• •••••• ••••• •• dawn, run to ••• •••••', $none->text);
        self::assertSame([Understanding::None, 0], [$none->understanding, $none->proficiency]);

        $half = new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 50));
        self::assertSame('••• •••••• falls at dawn, run to ••• •••••', $half->text);
        self::assertSame(Understanding::Partial, $half->understanding);
    }

    public function testAKnownWordIsFoundWholeAndExactlyAsWritten(): void
    {
        $obscure = fn (string $content, string ...$known): string => new Interpreter()->understand(Message::spoken($content, $this->dwarvish, 'letter-1')->withKnownWords(...$known), LanguageSkills::none())->text;

        self::assertSame('Rose, •••• •• •••••••• •••••••', $obscure('Rose, rose et Roseline MacRose', 'Rose'));
        self::assertSame('••Alice••••••• Alice', $obscure("d'Alice-Berthe Alice", 'Alice'));
        self::assertSame('••Élise••••É•••', $obscure("d'Élise-et-É-là", 'É', 'Élise'));
        self::assertSame('Port-Royal ••••', $obscure('Port-Royal Port', 'Port-Royal'));
        self::assertSame('🔥• •••', $obscure("🔥🏰 👩\u{200D}🚀", '🔥', '👩', '🚀'));
        self::assertSame('a/b.c •/•••', $obscure('a/b.c a/bxc', 'a/b.c'));
    }

    public function testAMessageOfKnownWordsAloneIsFullyUnderstood(): void
    {
        $message = Message::spoken('Brienne!', $this->dwarvish, 'letter-1')->withOriginal('Bryn!')->withKnownWords('Brienne');
        $comprehension = new Interpreter()->understand($message, LanguageSkills::none());

        self::assertSame([Understanding::Full, 'Brienne!'], [$comprehension->understanding, $comprehension->text]);
    }

    public function testAKnownWordNeitherCountsAsUnderstoodNorReplacesTheOriginalWording(): void
    {
        $message = Message::spoken('Brienne falls', $this->dwarvish, 'letter-1')->withOriginal('Brienne dantar')->withKnownWords('Brienne');

        $heard = new Interpreter()->understand($message, LanguageSkills::none());
        self::assertSame([Understanding::SoundedOut, 'Brienne dantar'], [$heard->understanding, $heard->text]);

        $drawn = Message::spoken('Brienne falls', $this->dwarvish, 'letter-2')->withKnownWords('Brienne');
        $proficient = new Interpreter()->understand($drawn, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 1));
        self::assertSame([Understanding::None, 'Brienne •••••'], [$proficient->understanding, $proficient->text]);
    }

    public function testTheKnownWordsOfTheMessageAndOfTheTranslationAreShownInTheTranslation(): void
    {
        $gloss = Message::spoken('Ami de Brienne et de Tarth', $this->common, 'letter-1')->withKnownWords('Tarth');
        $message = Message::spoken('Friend', $this->dwarvish, 'seed')->withKnownWords('Brienne')->withTranslation($gloss);

        $comprehension = new Interpreter()->understand($message, LanguageSkills::none()->with($this->common, Skill::Understand, 1));

        self::assertSame(['••• •• Brienne et •• Tarth', $this->common], [$comprehension->text, $comprehension->language]);
    }

    public function testARelatedLanguageGivesAShareOfItsProficiency(): void
    {
        $aquan = new Language('aquan', 'Aquan', $this->runes);
        $dwarvish = $this->dwarvish->relatedTo($aquan, 50);
        $interpreter = new Interpreter();
        $speaker = LanguageSkills::none()->withAll($aquan, 100);

        $heard = $interpreter->understand(Message::spoken(self::SENTENCE, $dwarvish, 'letter-1'), $speaker);
        self::assertSame($this->hear(50)->text, $heard->text);
        self::assertSame([Understanding::Partial, 50], [$heard->understanding, $heard->proficiency]);

        $written = Message::written(self::SENTENCE, $dwarvish, 'letter-1');
        self::assertSame(0, $interpreter->understand($written, $speaker)->proficiency);
        self::assertSame(50, $interpreter->understand($written, $speaker->withScript($this->runes))->proficiency);
        self::assertSame(0, $interpreter->understand(Message::spoken('Friend', $aquan, 'seed'), LanguageSkills::none()->withAll($dwarvish, 100))->proficiency);
    }

    public function testReadingAsksForTheScriptAndTheReadingSkill(): void
    {
        $message = Message::written(self::SENTENCE, $this->dwarvish, 'letter-1');
        $listener = LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 100)->withScript($this->runes);
        $illiterate = LanguageSkills::none()->with($this->dwarvish, Skill::Read, 100);
        $reader = $illiterate->withScript($this->runes);
        $interpreter = new Interpreter();

        self::assertSame(Understanding::None, $interpreter->understand($message, $listener)->understanding);
        self::assertSame(Understanding::None, $interpreter->understand($message, $illiterate)->understanding);
        self::assertSame(0, $interpreter->understand($message, $illiterate)->proficiency);
        self::assertSame(Understanding::Full, $interpreter->understand($message, $reader)->understanding);
        self::assertSame(Understanding::Full, $interpreter->understand(Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1'), $listener)->understanding);
        self::assertSame(Understanding::None, $interpreter->understand(Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1'), $reader)->understanding);
    }

    public function testTheBestVersionIsReadAndTheMessageWinsATie(): void
    {
        $gloss = Message::spoken('Run to the hills at dawn', $this->common, 'gloss');
        $message = Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1')->withTranslation($gloss);
        $traveller = LanguageSkills::none()->with($this->common, Skill::Understand, 100);
        $scholar = $traveller->with($this->dwarvish, Skill::Understand, 100);
        $both = LanguageSkills::none()->with($this->common, Skill::Understand, 50)->with($this->dwarvish, Skill::Understand, 50);

        $translated = new Interpreter()->understand($message, $traveller);

        self::assertSame([Understanding::Full, 'Run to the hills at dawn', $this->common, 100, true], [$translated->understanding, $translated->text, $translated->language, $translated->proficiency, $translated->translated]);
        self::assertSame([self::SENTENCE, false], [new Interpreter()->understand($message, $scholar)->text, new Interpreter()->understand($message, $scholar)->translated]);
        self::assertSame([$this->dwarvish, false], [new Interpreter()->understand($message, $both)->language, new Interpreter()->understand($message, $both)->translated]);
    }

    public function testTheBestOfSeveralTranslationsIsRead(): void
    {
        $elvish = new Language('elvish', 'Elvish');
        $message = Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1')
            ->withTranslation(Message::spoken('Elvish words', $elvish, 'e'))
            ->withTranslation(Message::spoken('Common words', $this->common, 'c'));
        $skills = LanguageSkills::none()->with($elvish, Skill::Understand, 100)->with($this->common, Skill::Understand, 60);

        self::assertSame('Elvish words', new Interpreter()->understand($message, $skills)->text);
        self::assertSame('Common words', new Interpreter()->understand($message, $skills->with($this->common, Skill::Understand, 100)->with($elvish, Skill::Understand, 40))->text);
    }

    public function testAListenerWhoGetsNoWordHearsTheOriginalWording(): void
    {
        $message = Message::spoken('Friend', $this->dwarvish, 'letter-1')->withOriginal('Mellon');
        $unlucky = LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 50);

        $heard = new Interpreter()->understand($message, LanguageSkills::none());

        self::assertSame([Understanding::SoundedOut, 'Mellon', $this->dwarvish, 0, false], [$heard->understanding, $heard->text, $heard->language, $heard->proficiency, $heard->translated]);
        self::assertSame([Understanding::SoundedOut, 50], [new Interpreter()->understand($message, $unlucky)->understanding, new Interpreter()->understand($message, $unlucky)->proficiency]);
        self::assertSame('Friend', new Interpreter()->understand($message, $unlucky->with($this->dwarvish, Skill::Understand, 100))->text);
    }

    public function testAReaderOfTheScriptSoundsOutTheOriginalTransliterated(): void
    {
        $message = Message::written('Friend', $this->dwarvish, 'letter-1')->withOriginal('ᛗᛖᛚᛚon');
        $literate = LanguageSkills::none()->withScript($this->runes);

        $sounded = new Interpreter()->understand($message, $literate);

        self::assertSame([Understanding::SoundedOut, 'mellon', $this->dwarvish, 0, false], [$sounded->understanding, $sounded->text, $sounded->language, $sounded->proficiency, $sounded->translated]);
        self::assertSame(50, new Interpreter()->understand($message, $literate->with($this->dwarvish, Skill::Read, 50))->proficiency);
        self::assertSame([Understanding::None, '••••••'], [new Interpreter()->understand($message, LanguageSkills::none())->understanding, new Interpreter()->understand($message, LanguageSkills::none())->text]);
    }

    public function testAnUnluckyReaderOfATranslationGetsNothingOfIt(): void
    {
        $message = Message::spoken('Friend', $this->dwarvish, 'seed')->withTranslation(Message::spoken('Ami', $this->common, 'letter-1'));

        $comprehension = new Interpreter()->understand($message, LanguageSkills::none()->with($this->common, Skill::Understand, 1));

        self::assertSame([Understanding::None, '•••', $this->common, 1, true], [$comprehension->understanding, $comprehension->text, $comprehension->language, $comprehension->proficiency, $comprehension->translated]);
    }

    public function testATextWithoutWordsIsGotWithAnyProficiency(): void
    {
        $message = Message::spoken('… !', $this->dwarvish, 'seed');

        self::assertSame([Understanding::Full, '… !'], [$this->understanding($message, 1), new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, 1))->text]);
        self::assertSame(Understanding::None, $this->understanding($message, 0));
    }

    public function testTheObscurerReceivesEachWordMissedAndTheVersionRead(): void
    {
        $obscurer = new class implements Obscurer {
            /** @var list<array{string, string}> */
            public array $calls = [];

            public function obscure(string $word, Message $message): string
            {
                $this->calls[] = [$word, $message->seed];

                return '[?]';
            }
        };
        $message = Message::spoken('Friend', $this->dwarvish, 'seed')->withTranslation(Message::spoken('Run to', $this->common, 'letter-1'));

        $comprehension = new Interpreter($obscurer)->understand($message, LanguageSkills::none()->with($this->common, Skill::Understand, 1));

        self::assertSame('[?] [?]', $comprehension->text);
        self::assertSame([['Run', 'letter-1'], ['to', 'letter-1']], $obscurer->calls);
        self::assertSame('[?]Alice [?]Bob', new Interpreter($obscurer)->understand(Message::spoken("d'Alice d'Bob", $this->dwarvish, 'seed')->withKnownWords('Alice', 'Bob'), LanguageSkills::none())->text);
        self::assertSame('ᚷᚷᚷ', new Interpreter(new GlyphObscurer('ᚷ'))->understand(Message::spoken('Run', $this->dwarvish, 'seed'), LanguageSkills::none())->text);
    }

    public function testEachCharacterOfTheAudienceGetsTheirOwnComprehension(): void
    {
        $message = Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1');

        $comprehensions = new Interpreter()->understandAll($message, [
            'bruni' => LanguageSkills::none()->withAll($this->dwarvish, 100),
            7 => LanguageSkills::none(),
        ]);

        self::assertSame(['bruni', 7], array_keys($comprehensions));
        self::assertSame(self::SENTENCE, $comprehensions['bruni']->text);
        self::assertSame(Understanding::None, $comprehensions[7]->understanding);
        self::assertSame([], new Interpreter()->understandAll($message, []));
    }

    private function hear(int $proficiency): Comprehension
    {
        $message = Message::spoken(self::SENTENCE, $this->dwarvish, 'letter-1');

        return new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, $proficiency));
    }

    private function understanding(Message $message, int $proficiency): Understanding
    {
        return new Interpreter()->understand($message, LanguageSkills::none()->with($this->dwarvish, Skill::Understand, $proficiency))->understanding;
    }
}

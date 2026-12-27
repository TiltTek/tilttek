<?php

declare(strict_types=1);

namespace Tilttek\Polyglot\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Polyglot\Exception\InvalidLanguage;
use Tilttek\Polyglot\Exception\PolyglotExceptionInterface;
use Tilttek\Polyglot\GlyphObscurer;
use Tilttek\Polyglot\Guard;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\Medium;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Script;

#[CoversClass(Script::class)]
#[CoversClass(Language::class)]
#[CoversClass(Message::class)]
#[CoversClass(GlyphObscurer::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidLanguage::class)]
final class ValuesTest extends TestCase
{
    public function testAScriptTransliteratesTheLongestSequenceFirst(): void
    {
        $runes = new Script('runes', 'Runes', ['ᚦ' => 'th', 'ᚦᚦ' => 'tt', 'ᚠ' => 'f', '1' => 'one']);

        self::assertSame(['runes', 'Runes'], [$runes->id, $runes->name]);
        self::assertSame('ttf thx one', $runes->transliterate('ᚦᚦᚠ ᚦx 1'));
        self::assertSame('ᚦ', new Script('runes', 'Runes')->transliterate('ᚦ'));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function badTransliterations(): iterable
    {
        yield 'empty sequence' => [['' => 'a']];
        yield 'sequence not UTF-8' => [["\xFF" => 'a']];
        yield 'letters not UTF-8' => [['a' => "\xFF"]];
    }

    /**
     * @param array<string, string> $transliteration
     */
    #[DataProvider('badTransliterations')]
    public function testAScriptRefusesABadTransliteration(array $transliteration): void
    {
        $this->expectExceptionObject(InvalidLanguage::because('A transliteration maps non-empty UTF-8 sequences to UTF-8 letters.'));

        new Script('runes', 'Runes', $transliteration);
    }

    public function testALanguageIsWrittenWhenItHasAScript(): void
    {
        $runes = new Script('runes', 'Runes');
        $dwarvish = new Language('dwarvish', 'Dwarvish', $runes);

        self::assertSame(['dwarvish', 'Dwarvish', $runes], [$dwarvish->id, $dwarvish->name, $dwarvish->script]);
        self::assertTrue($dwarvish->isWritten());
        self::assertFalse(new Language('drum', 'Drum talk')->isWritten());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badNames(): iterable
    {
        yield 'empty' => ['', 'The identifier of a language is a UTF-8 text of 1 to 255 bytes, not blank.'];
        yield 'blank' => [" \t", 'The identifier of a language is a UTF-8 text of 1 to 255 bytes, not blank.'];
        yield 'too long' => [str_repeat('a', 256), 'The identifier of a language is a UTF-8 text of 1 to 255 bytes, not blank.'];
        yield 'not UTF-8' => ["\xFF", 'The identifier of a language is a UTF-8 text of 1 to 255 bytes, not blank.'];
    }

    #[DataProvider('badNames')]
    public function testANameIsRefusedOutOfItsShape(string $id, string $message): void
    {
        $this->expectExceptionObject(InvalidLanguage::because($message));

        new Language($id, 'Elvish');
    }

    public function testANameOfTheLongestLengthIsKept(): void
    {
        self::assertSame(255, \strlen(new Language(str_repeat('a', 255), 'Elvish')->id));
        self::assertSame(' x ', new Language(' x ', 'Elvish')->id);
    }

    public function testEveryNameIsChecked(): void
    {
        $refusals = [];

        foreach ([
            static fn (): Language => new Language('elvish', ''),
            static fn (): Script => new Script('', 'Runes'),
            static fn (): Script => new Script('runes', ''),
            static fn (): Message => Message::spoken('Hello', new Language('elvish', 'Elvish'), ''),
        ] as $make) {
            try {
                $make();
            } catch (InvalidLanguage $refusal) {
                $refusals[] = $refusal->getMessage();
            }
        }

        self::assertSame([
            'The name of a language is a UTF-8 text of 1 to 255 bytes, not blank.',
            'The identifier of a script is a UTF-8 text of 1 to 255 bytes, not blank.',
            'The name of a script is a UTF-8 text of 1 to 255 bytes, not blank.',
            'The seed of a message is a UTF-8 text of 1 to 255 bytes, not blank.',
        ], $refusals);
    }

    public function testAMessageIsSpokenOrWritten(): void
    {
        $runes = new Script('runes', 'Runes');
        $letters = new Script('letters', 'Letters');
        $dwarvish = new Language('dwarvish', 'Dwarvish', $runes);

        $spoken = Message::spoken('Hello', $dwarvish, 'seed');
        $written = Message::written('Hello', $dwarvish, 'seed');
        $spelled = Message::written('Hello', new Language('drum', 'Drum talk'), 'seed', $letters);

        self::assertSame(['Hello', $dwarvish, Medium::Speech, null, 'seed', null, []], [$spoken->content, $spoken->language, $spoken->medium, $spoken->script, $spoken->seed, $spoken->original, $spoken->translations]);
        self::assertSame([Medium::Writing, $runes], [$written->medium, $written->script]);
        self::assertSame($letters, Message::written('Hello', $dwarvish, 'seed', $letters)->script);
        self::assertSame($letters, $spelled->script);
    }

    public function testAMessageKeepsItsOriginalAndItsTranslations(): void
    {
        $elvish = new Language('elvish', 'Elvish', new Script('tengwar', 'Tengwar'));
        $common = new Language('common', 'Common', new Script('letters', 'Letters'));
        $first = Message::written('Friend', $common, 'gloss-1');
        $second = Message::written('Ami', $common, 'gloss-2');

        $message = Message::written('Friend', $elvish, 'door')->withTranslation($first)->withOriginal('Mellon')->withTranslation($second);

        self::assertSame('Mellon', $message->original);
        self::assertSame([$first, $second], $message->translations);
        self::assertSame(['Friend', $elvish, 'door'], [$message->content, $message->language, $message->seed]);
        self::assertSame($elvish->script, $message->withOriginal('Mellon')->script);
        self::assertSame(Medium::Writing, $message->withTranslation($first)->medium);
    }

    public function testAWrittenMessageNeedsAScript(): void
    {
        $this->expectExceptionObject(InvalidLanguage::because('The language "drum" has no script: name the one a message in it is written with.'));

        Message::written('Boom', new Language('drum', 'Drum talk'), 'seed');
    }

    public function testATranslationReachesItsAudienceTheSameWay(): void
    {
        $common = new Language('common', 'Common', new Script('letters', 'Letters'));

        $this->expectExceptionObject(InvalidLanguage::because('A translation reaches its audience the way the message does: both spoken or both written.'));

        Message::spoken('Hello', $common, 'seed')->withTranslation(Message::written('Hello', $common, 'seed'));
    }

    public function testATextIsBoundedAndUtf8(): void
    {
        $common = new Language('common', 'Common');
        $longest = str_repeat('a', 65_536);
        $refusals = [];

        self::assertSame($longest, Message::spoken($longest, $common, 'seed')->content);
        self::assertSame($longest, Message::spoken('', $common, 'seed')->withOriginal($longest)->original);

        foreach ([
            static fn (): Message => Message::spoken($longest.'a', $common, 'seed'),
            static fn (): Message => Message::written("\xFF", $common, 'seed', new Script('letters', 'Letters')),
            static fn (): Message => Message::spoken('', $common, 'seed')->withOriginal("\xFF"),
        ] as $make) {
            try {
                $make();
            } catch (InvalidLanguage $refusal) {
                $refusals[] = $refusal->getMessage();
            }
        }

        self::assertSame([
            'The content of a message is a UTF-8 text of at most 65536 bytes.',
            'The content of a message is a UTF-8 text of at most 65536 bytes.',
            'The original of a message is a UTF-8 text of at most 65536 bytes.',
        ], $refusals);
    }

    public function testARelatedLanguageGivesAShareOfOneToAHundred(): void
    {
        $runes = new Script('runes', 'Runes');
        $ignan = new Language('ignan', 'Ignan', $runes);
        $aquan = new Language('aquan', 'Aquan');
        $refusals = [];

        $related = $ignan->relatedTo($aquan, 1)->relatedTo(new Language('7', 'Seventh'), 100);
        self::assertSame(['ignan', 'Ignan', $runes], [$related->id, $related->name, $related->script]);
        self::assertSame([7 => 100, 'aquan' => 1], $related->related);
        self::assertSame(['aquan' => 60], $ignan->relatedTo($aquan, 50)->relatedTo($aquan, 60)->related);
        self::assertSame([], $ignan->related);

        foreach ([
            static fn (): Language => $ignan->relatedTo($aquan, 0),
            static fn (): Language => $ignan->relatedTo($aquan, 101),
            static fn (): Language => $ignan->relatedTo($ignan, 50),
            static fn (): Language => new Language('7', 'Seventh', related: [7 => 50]),
            static fn (): Language => new Language('ignan', 'Ignan', related: [' ' => 50]),
        ] as $make) {
            try {
                $make();
            } catch (InvalidLanguage $refusal) {
                $refusals[] = $refusal->getMessage();
            }
        }

        self::assertSame([
            'The share a related language gives is 1 to 100, not 0.',
            'The share a related language gives is 1 to 100, not 101.',
            'The language "ignan" is not related to itself.',
            'The language "7" is not related to itself.',
            'The identifier of a related language is a UTF-8 text of 1 to 255 bytes, not blank.',
        ], $refusals);
    }

    public function testAMessageKeepsItsKnownWords(): void
    {
        $common = new Language('common', 'Common');
        $message = Message::spoken('Brienne of Tarth', $common, 'seed')->withKnownWords('Brienne', 'Tarth')->withKnownWords('Brienne', 'Rose');

        self::assertSame(['Brienne', 'Tarth', 'Rose'], $message->knownWords);
        self::assertSame($message->knownWords, $message->withOriginal('Bryn')->withTranslation(Message::spoken('Ami', $common, 'gloss'))->knownWords);

        $words = array_map(strval(...), range(1, 64));
        self::assertSame($words, Message::spoken('', $common, 'seed')->withKnownWords(...$words)->withKnownWords('64')->knownWords);

        $this->expectExceptionObject(InvalidLanguage::because('A message has at most 64 known words, not 65.'));
        Message::spoken('', $common, 'seed')->withKnownWords(...$words)->withKnownWords('65');
    }

    public function testAKnownWordIsNotBlank(): void
    {
        $this->expectExceptionObject(InvalidLanguage::because('A known word is a UTF-8 text of 1 to 255 bytes, not blank.'));

        Message::spoken('', new Language('common', 'Common'), 'seed')->withKnownWords(' ');
    }

    public function testTheGlyphObscurerHidesEveryCharacter(): void
    {
        $message = Message::spoken('Élan', new Language('common', 'Common'), 'seed');

        self::assertSame('••••', new GlyphObscurer()->obscure('Élan', $message));
        self::assertSame('ᚷᚷᚷ', new GlyphObscurer('ᚷ')->obscure('été', $message));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badGlyphs(): iterable
    {
        yield 'empty' => [''];
        yield 'two characters' => ['ab'];
        yield 'not UTF-8' => ["\xFF"];
    }

    #[DataProvider('badGlyphs')]
    public function testTheGlyphIsOneCharacter(string $glyph): void
    {
        $this->expectExceptionObject(InvalidLanguage::because('The glyph of an obscured word is one UTF-8 character.'));

        new GlyphObscurer($glyph);
    }

    public function testEveryExceptionIsCaughtByTheInterface(): void
    {
        self::assertInstanceOf(PolyglotExceptionInterface::class, InvalidLanguage::because('Refused.'));
        self::assertSame('Refused.', InvalidLanguage::because('Refused.')->getMessage());
    }
}

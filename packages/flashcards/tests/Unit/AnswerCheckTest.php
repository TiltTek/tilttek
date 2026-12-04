<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use Phil\SpacedRepetition\Rating;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Flashcards\AnswerCheck;
use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Internal\Fold;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;
use Tilttek\Flashcards\Verdict;

#[CoversClass(AnswerCheck::class)]
#[CoversClass(Verdict::class)]
#[CoversClass(Fold::class)]
final class AnswerCheckTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, Verdict}>
     */
    public static function answers(): iterable
    {
        yield 'the same' => ['Prone', 'Prone', Verdict::Exact];
        yield 'case and accents' => ['a TERRE', 'À terre', Verdict::Exact];
        yield 'punctuation and spaces' => ['  lying   down ', 'Lying down.', Verdict::Exact];
        yield 'a compatibility form' => ['ﬁre', 'fire', Verdict::Exact];
        yield 'a decomposed accent' => ["epe\u{0301}e", 'Épée', Verdict::Exact];
        yield 'one letter wrong' => ['Prome', 'Prone', Verdict::Close];
        yield 'one letter missing' => ['Pron', 'Prone', Verdict::Close];
        yield 'one letter more' => ['Proone', 'Prone', Verdict::Close];
        yield 'two slips in a short word' => ['Prmoe', 'Prone', Verdict::Wrong];
        yield 'two slips in a long answer' => ['Lyin on the grund', 'Lying on the ground', Verdict::Close];
        yield 'four slips in a long answer' => ['Lyin on th grnd', 'Lying on the ground', Verdict::Wrong];
        yield 'a short answer has no slips' => ['d8', 'd6', Verdict::Wrong];
        yield 'three letters have no slips' => ['cat', 'car', Verdict::Wrong];
        yield 'four letters have one' => ['cart', 'card', Verdict::Close];
        yield 'a wrong number' => ['Armor class 16', 'Armor class 18', Verdict::Wrong];
        yield 'a number slipped among letters' => ['Armr class 18', 'Armor class 18', Verdict::Close];
        yield 'numbers in another order' => ['class 81', 'class 18', Verdict::Wrong];
        yield 'a missing number' => ['Armor class', 'Armor class 18', Verdict::Wrong];
        yield 'nothing typed' => ['', 'Prone', Verdict::Wrong];
        yield 'only punctuation typed' => ['?!', 'Prone', Verdict::Wrong];
        yield 'an empty back' => ['Prone', '...', Verdict::Wrong];
        yield 'typed not UTF-8' => ["Pron\xC3", 'Prone', Verdict::Wrong];
        yield 'expected not UTF-8' => ['Prone', "Pron\xC3", Verdict::Wrong];
        yield 'too different in length' => ['Lying', 'Lying on the ground', Verdict::Wrong];
        yield 'nothing typed and nothing to type' => ['', '...', Verdict::Wrong];
        yield 'a letter more before' => ['xprone', 'prone', Verdict::Close];
        yield 'a letter missing before' => ['rone', 'prone', Verdict::Close];
        yield 'a letter more and a letter missing before' => ['xrone', 'prone', Verdict::Close];
        yield 'a letter more first and a letter wrong' => ['xabcdefghijkz', 'abcdefghijkl', Verdict::Close];
        yield 'a letter missing first and a letter wrong' => ['bcdefghijkz', 'abcdefghijkl', Verdict::Close];
        yield 'a sharp s folds to two letters' => ['STRASSE', 'Straße', Verdict::Exact];
        yield 'multibyte letters count once' => ['Ωμεγα', 'Ωμέγαα', Verdict::Close];
    }

    #[DataProvider('answers')]
    public function testItComparesATypedAnswer(string $typed, string $expected, Verdict $verdict): void
    {
        self::assertSame($verdict, new AnswerCheck()->check($typed, $expected));
    }

    /**
     * @return iterable<string, array{string, Verdict}>
     */
    public static function slipsAtTheEdgesOfTheBand(): iterable
    {
        $expected = 'abcdefghijklmnopqrstuvwxyzabcd';

        yield 'five letters before' => ['vwxyz'.$expected, Verdict::Close];
        yield 'five letters after' => [$expected.'vwxyz', Verdict::Close];
        yield 'five letters missing first' => [substr($expected, 5), Verdict::Close];
        yield 'five letters missing last' => [substr($expected, 0, 25), Verdict::Close];
        yield 'shifted by three' => ['zzz'.substr($expected, 0, 27), Verdict::Wrong];
        yield 'five letters replaced in place' => ['xbcdexghijxlmnoxqrstxvwxyxabcd', Verdict::Wrong];
        yield 'four letters replaced in place' => ['xbcdexghijxlmnoxqrstuvwxyzabcd', Verdict::Close];
        yield 'five letters replaced at the end' => ['abcdefghijklmnopqrstuvwxyxxxxx', Verdict::Close];
        yield 'six letters replaced at the end' => ['abcdefghijklmnopqrstuvwxxxxxxx', Verdict::Wrong];
        yield 'one swapped pair' => ['bacdefghijklmnopqrstuvwxyzabcd', Verdict::Close];
    }

    #[DataProvider('slipsAtTheEdgesOfTheBand')]
    public function testALongAnswerAllowsFiveSlipsAndNoMore(string $typed, Verdict $verdict): void
    {
        self::assertSame($verdict, new AnswerCheck()->check($typed, 'abcdefghijklmnopqrstuvwxyzabcd'));
    }

    public function testTheSlipsGrowWithTheLength(): void
    {
        self::assertSame(0, AnswerCheck::slips(0));
        self::assertSame(0, AnswerCheck::slips(3));
        self::assertSame(1, AnswerCheck::slips(4));
        self::assertSame(1, AnswerCheck::slips(11));
        self::assertSame(2, AnswerCheck::slips(12));
        self::assertSame(4, AnswerCheck::slips(29));
        self::assertSame(5, AnswerCheck::slips(30));
        self::assertSame(5, AnswerCheck::slips(200));
    }

    public function testAnAnswerOfTheLongestLengthIsComparedLetterByLetter(): void
    {
        $expected = str_repeat('abcde ', 33).'ab';
        $typed = 'x'.substr($expected, 1);

        self::assertSame(200, mb_strlen($expected));
        self::assertSame(Verdict::Close, new AnswerCheck()->check($typed, $expected));
    }

    public function testALongerExpectedAnswerIsOnlyComparedExactly(): void
    {
        $expected = str_repeat('abcde ', 33).'abc';
        $typed = 'x'.substr($expected, 1);

        self::assertSame(Verdict::Wrong, new AnswerCheck()->check($typed, $expected));
        self::assertSame(Verdict::Exact, new AnswerCheck()->check(strtoupper($expected), $expected));
    }

    public function testAnExpectedAnswerOneLetterBeyondTheLongestIsOnlyComparedExactly(): void
    {
        $expected = str_repeat('a', 201);

        self::assertSame(Verdict::Wrong, new AnswerCheck()->check(str_repeat('a', 200), $expected));
        self::assertSame(Verdict::Wrong, new AnswerCheck()->check('b'.str_repeat('a', 200), $expected));
        self::assertSame(Verdict::Close, new AnswerCheck()->check(str_repeat('a', 200), str_repeat('a', 199).'b'));
    }

    public function testALongerTypedAnswerIsOnlyComparedExactly(): void
    {
        $expected = str_repeat('abcde ', 33).'ab';

        self::assertSame(Verdict::Wrong, new AnswerCheck()->check($expected.'c', $expected));
    }

    public function testItChecksTheBackOfACardInALocale(): void
    {
        $card = new Flashcard('custom/a', CardKind::Custom, Material::text('Prone', 'À terre'), Material::text('Lying down', 'Allongé'), Material::source());
        $check = new AnswerCheck();

        self::assertSame(Verdict::Exact, $check->checkCard($card, 'allonge', 'fr'));
        self::assertSame(Verdict::Wrong, $check->checkCard($card, 'allonge'));
        self::assertSame(Verdict::Exact, $check->checkCard($card, 'lying down'));
    }

    public function testEachVerdictOffersAnAnswer(): void
    {
        self::assertSame(Rating::Good, Verdict::Exact->rating());
        self::assertSame(Rating::Hard, Verdict::Close->rating());
        self::assertSame(Rating::Again, Verdict::Wrong->rating());
    }

    public function testTheFoldingKeepsWordsAndDigits(): void
    {
        self::assertSame('epee de 2 m', Fold::words(' Épée — de 2 m ! '));
        self::assertSame('218', Fold::digits('class 2 a 18'));
        self::assertSame('', Fold::digits('class'));
    }
}

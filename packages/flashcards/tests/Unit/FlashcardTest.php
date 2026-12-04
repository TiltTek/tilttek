<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\Direction;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;
use Tilttek\RpgSystems\Translations;

#[CoversClass(Flashcard::class)]
#[CoversClass(InvalidFlashcard::class)]
#[CoversClass(Direction::class)]
final class FlashcardTest extends TestCase
{
    public function testItKeepsWhatItIsGiven(): void
    {
        $card = new Flashcard('rule/lanterns@1.0:condition.prone', CardKind::Rule, Material::text('Prone', 'À terre'), Material::text('Lying down.', 'Au sol.'), Material::source(), 'condition', 'lanterns', 'p. 12');

        self::assertSame('rule/lanterns@1.0:condition.prone', $card->id);
        self::assertSame(CardKind::Rule, $card->kind);
        self::assertSame('condition', $card->category);
        self::assertSame('lanterns', $card->system);
        self::assertSame('p. 12', $card->page);
        self::assertSame('Prone', $card->front());
        self::assertSame('À terre', $card->front('fr_CA'));
        self::assertSame('Au sol.', $card->back('fr'));
        self::assertSame('Lying down.', $card->back());
        self::assertSame('Lying down.', $card->back('de'));
        self::assertFalse($card->isReverse());
    }

    public function testAnIdentifierOfTheLongestLengthIsAccepted(): void
    {
        $id = 'a'.str_repeat('b', 254);

        self::assertSame($id, Material::card($id)->id);
        self::assertSame(255, Flashcard::MAX_ID_BYTES);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'a digit first' => ['1abc'];
        yield 'a dot first' => ['.abc'];
        yield 'a space' => ['custom/a b'];
        yield 'an accent' => ['custom/é'];
        yield 'a line break at the end' => ["custom/a\n"];
        yield 'too long' => ['a'.str_repeat('b', 255)];
    }

    #[DataProvider('badIdentifiers')]
    public function testABadIdentifierIsRefused(string $id): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('must be 1 to 255 bytes, a letter first');

        Material::card($id);
    }

    public function testEveryAllowedCharacterIsAccepted(): void
    {
        self::assertSame('Az0._:@+~/-', Material::card('Az0._:@+~/-')->id);
    }

    public function testAnEmptyFrontIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The card "custom/a" has an empty front or back.');

        new Flashcard('custom/a', CardKind::Custom, new Translations(), Material::text('Back'), Material::source());
    }

    public function testAnEmptyBackIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('empty front or back');

        new Flashcard('custom/a', CardKind::Custom, Material::text('Front'), new Translations(), Material::source());
    }

    public function testABadCategoryIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The category "Condition" of the card "custom/a" must be 1 to 96 lowercase letters');

        Material::card('custom/a', category: 'Condition');
    }

    public function testABadSystemIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The system "lanterns." of the card "custom/a"');

        new Flashcard('custom/a', CardKind::Custom, Material::text('F'), Material::text('B'), Material::source(), system: 'lanterns.');
    }

    public function testAPageOfTheLongestLengthIsAccepted(): void
    {
        $page = str_repeat('é', 100);

        self::assertSame($page, new Flashcard('custom/a', CardKind::Custom, Material::text('F'), Material::text('B'), Material::source(), page: $page)->page);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badPages(): iterable
    {
        yield 'blank' => ['  '];
        yield 'too long' => [str_repeat('é', 101)];
        yield 'two lines' => ["p. 1\np. 2"];
        yield 'a tab' => ["p.\t1"];
        yield 'a delete character' => ["p. 1\x7F"];
        yield 'not UTF-8' => ["p. \xC3"];
    }

    #[DataProvider('badPages')]
    public function testABadPageIsRefused(string $page): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The page of the card "custom/a" must be 1 to 100 characters of UTF-8 on one line.');

        new Flashcard('custom/a', CardKind::Custom, Material::text('F'), Material::text('B'), Material::source(), page: $page);
    }

    public function testACustomCardIsIdentifiedByItsKey(): void
    {
        $card = Flashcard::custom('house.crit', Material::text('Critical hit'), Material::text('Roll the damage dice twice.'), Material::source(), 'combat', 'lanterns');

        self::assertSame('custom/house.crit', $card->id);
        self::assertSame(CardKind::Custom, $card->kind);
        self::assertSame('combat', $card->category);
        self::assertSame('lanterns', $card->system);
    }

    public function testACustomCardWithABadKeyIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The key "House/crit" of a card must be 1 to 96');

        Flashcard::custom('House/crit', Material::text('F'), Material::text('B'), Material::source());
    }

    public function testTheReverseCardSwapsItsFaces(): void
    {
        $card = new Flashcard('rule/a', CardKind::Rule, Material::text('Prone'), Material::text('Lying down.'), Material::source(), 'condition', 'lanterns', 'p. 3');
        $reverse = $card->reversed();

        self::assertSame('rule/a~reverse', $reverse->id);
        self::assertTrue($reverse->isReverse());
        self::assertSame('Lying down.', $reverse->front());
        self::assertSame('Prone', $reverse->back());
        self::assertSame(CardKind::Rule, $reverse->kind);
        self::assertSame($card->provenance, $reverse->provenance);
        self::assertSame('condition', $reverse->category);
        self::assertSame('lanterns', $reverse->system);
        self::assertSame('p. 3', $reverse->page);

        $forward = $reverse->reversed();

        self::assertSame('rule/a', $forward->id);
        self::assertFalse($forward->isReverse());
        self::assertSame('Prone', $forward->front());
    }

    public function testAReverseBeyondTheLongestIdentifierIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);

        Material::card('a'.str_repeat('b', 250))->reversed();
    }

    public function testTheFingerprintIgnoresTheOrderOfTheLocales(): void
    {
        $one = new Flashcard('custom/a', CardKind::Custom, Translations::of(['en' => 'Prone', 'fr' => 'À terre']), Translations::of(['fr' => 'Au sol', 'en' => 'Down']), Material::source());
        $two = new Flashcard('custom/b', CardKind::Rule, Translations::of(['fr' => 'À terre', 'en' => 'Prone']), Translations::of(['en' => 'Down', 'fr' => 'Au sol']), Material::source('Other'));

        self::assertSame($one->fingerprint(), $two->fingerprint());
        self::assertSame(hash('xxh128', '[{"en":"Prone","fr":"À terre"},{"en":"Down","fr":"Au sol"}]'), $one->fingerprint());
    }

    public function testTheFingerprintChangesWithTheFaces(): void
    {
        $card = Material::card(front: 'Prone', back: 'Down');

        self::assertNotSame($card->fingerprint(), Material::card(front: 'Prone', back: 'Lying')->fingerprint());
        self::assertNotSame($card->fingerprint(), Material::card(front: 'Prone!', back: 'Down')->fingerprint());
        self::assertNotSame($card->fingerprint(), $card->reversed()->fingerprint());
    }

    public function testTheDirectionsSayWhichCardsTheyGive(): void
    {
        self::assertTrue(Direction::Forward->includesForward());
        self::assertFalse(Direction::Forward->includesReverse());
        self::assertFalse(Direction::Reverse->includesForward());
        self::assertTrue(Direction::Reverse->includesReverse());
        self::assertTrue(Direction::Both->includesForward());
        self::assertTrue(Direction::Both->includesReverse());
    }

    public function testInvalidFlashcardKeepsItsCause(): void
    {
        $cause = new RuntimeException('cause');
        $exception = InvalidFlashcard::because('reason', $cause);

        self::assertSame('reason', $exception->getMessage());
        self::assertSame($cause, $exception->getPrevious());
        self::assertNull(InvalidFlashcard::because('reason')->getPrevious());
    }
}

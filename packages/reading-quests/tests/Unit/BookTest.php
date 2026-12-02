<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingUnit;

#[CoversClass(Book::class)]
#[CoversClass(InvalidReadingQuest::class)]
final class BookTest extends TestCase
{
    public function testItKeepsItsIdentifierPagesAndFacts(): void
    {
        $book = new Book('rulebook', 320, ['system' => 'dnd5e', 'supplement' => true, 'edition' => 5]);

        self::assertSame('rulebook', $book->id);
        self::assertSame(320, $book->pages);
        self::assertSame(['edition' => 5, 'supplement' => true, 'system' => 'dnd5e'], $book->context()->values);
        self::assertSame(['edition' => 5, 'supplement' => true, 'system' => 'dnd5e', 'unit' => 'minutes'], $book->context(ReadingUnit::Minutes)->values);
        self::assertSame('pages', $book->context(ReadingUnit::Pages)->get('unit'));
    }

    public function testPagesAreOptionalAndBounded(): void
    {
        self::assertNull(new Book('novel')->pages);
        self::assertSame(1, new Book('leaflet', 1)->pages);
        self::assertSame(Book::MAX_PAGES, new Book('tome', Book::MAX_PAGES)->pages);
        self::assertSame([], new Book('novel')->facts);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function badPages(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-3];
        yield 'too many' => [Book::MAX_PAGES + 1];
    }

    #[DataProvider('badPages')]
    public function testItRefusesPagesOutOfBounds(int $pages): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A book has 1 to 100000 pages; "tome" has %d.', $pages));

        new Book('tome', $pages);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'leading dot' => ['.book'];
        yield 'space' => ['my book'];
        yield 'too long' => [str_repeat('a', 129)];
    }

    #[DataProvider('badIdentifiers')]
    public function testItRefusesAnIdentifierADocumentRefuses(string $id): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('A book identifier is the identifier of its document');

        new Book($id);
    }

    public function testItTakesTheLongestIdentifier(): void
    {
        self::assertSame(128, \strlen(new Book(str_repeat('b', 128))->id));
        self::assertSame('ch-3.part:2', new Book('ch-3.part:2')->id);
    }

    public function testItTakesFifteenFacts(): void
    {
        $facts = [];

        for ($i = 0; $i < Book::MAX_FACTS; ++$i) {
            $facts['f'.$i] = $i;
        }

        self::assertCount(15, new Book('tome', null, $facts)->facts);
        self::assertCount(16, new Book('tome', null, $facts)->context(ReadingUnit::Pages)->values);
    }

    public function testItRefusesSixteenFacts(): void
    {
        $facts = [];

        for ($i = 0; $i <= Book::MAX_FACTS; ++$i) {
            $facts['f'.$i] = $i;
        }

        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "tome" has at most 15 facts; it has 16.');

        new Book('tome', null, $facts);
    }

    public function testTheUnitFactIsReserved(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "tome" cannot set the fact "unit"');

        new Book('tome', null, ['unit' => 'pages']);
    }

    public function testAFactValueIsABooleanAnIntegerOrAString(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "tome" gives the fact "ratio" a value that is not a boolean, an integer or a string.');

        Book::checkFacts(['ratio' => 1.5], 'The book "tome"');
    }

    public function testAFactNameIsAString(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "tome" has a fact named 0; a fact name starts with a letter.');

        Book::checkFacts(['rpg'], 'The book "tome"');
    }

    public function testCheckedFactsComeBackAsGiven(): void
    {
        self::assertSame(['genre' => 'rpg', 'level' => 3, 'core' => false], Book::checkFacts(['genre' => 'rpg', 'level' => 3, 'core' => false], 'The step "x"'));
        self::assertSame([], Book::checkFacts([], 'The step "x"'));
    }

    public function testANullFactIsRefused(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('"empty"');

        Book::checkFacts(['empty' => null], 'The book "tome"');
    }

    public function testAFactNameOutOfShapeIsRefusedWithTheContextReason(): void
    {
        try {
            new Book('tome', null, ['Genre' => 'rpg']);
            self::fail('A fact name in capitals passed.');
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertStringStartsWith('The book "tome" has a fact out of shape: "Genre" is not a context entry name', $invalidReadingQuest->getMessage());
            self::assertInstanceOf(InvalidActivity::class, $invalidReadingQuest->getPrevious());
        }
    }

    public function testAFactStringOfMoreThanOneHundredBytesIsRefused(): void
    {
        self::assertSame(100, \strlen((string) new Book('tome', null, ['author' => str_repeat('a', 100)])->facts['author']));

        $this->expectException(InvalidReadingQuest::class);

        new Book('tome', null, ['author' => str_repeat('a', 101)]);
    }
}

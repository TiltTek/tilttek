<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuests\InMemoryBookShelf;

#[CoversClass(InMemoryBookShelf::class)]
#[CoversClass(UnknownBook::class)]
final class InMemoryBookShelfTest extends TestCase
{
    public function testItFindsABookByItsIdentifier(): void
    {
        $rulebook = new Book('rulebook', 320);
        $shelf = new InMemoryBookShelf([$rulebook, new Book('novel')]);

        self::assertTrue($shelf->has('rulebook'));
        self::assertTrue($shelf->has('novel'));
        self::assertFalse($shelf->has('atlas'));
        self::assertSame($rulebook, $shelf->get('rulebook'));
    }

    public function testAnEmptyShelfHoldsNothing(): void
    {
        self::assertFalse(new InMemoryBookShelf()->has('rulebook'));
    }

    public function testItTellsAnUnknownBook(): void
    {
        $this->expectException(UnknownBook::class);
        $this->expectExceptionMessageIsOrContains('The shelf holds no book "atlas".');

        new InMemoryBookShelf([new Book('rulebook')])->get('atlas');
    }

    public function testItRefusesABookTwice(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The shelf holds the book "rulebook" twice.');

        new InMemoryBookShelf([new Book('rulebook'), new Book('rulebook', 10)]);
    }

    public function testItHoldsAtMostOneHundredThousandBooks(): void
    {
        $books = static function (int $count): iterable {
            for ($i = 0; $i < $count; ++$i) {
                yield new Book('b'.$i);
            }
        };

        self::assertTrue(new InMemoryBookShelf($books(InMemoryBookShelf::MAX_BOOKS))->has('b99999'));

        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('A shelf in memory holds at most 100000 books.');

        new InMemoryBookShelf($books(InMemoryBookShelf::MAX_BOOKS + 1));
    }

    public function testItReadsPlainValues(): void
    {
        $shelf = InMemoryBookShelf::fromArray([
            'rulebook' => ['pages' => 320, 'facts' => ['system' => 'dnd5e']],
            'novel' => [],
            42 => ['pages' => 12],
        ]);

        self::assertSame(320, $shelf->get('rulebook')->pages);
        self::assertSame(['system' => 'dnd5e'], $shelf->get('rulebook')->facts);
        self::assertNull($shelf->get('novel')->pages);
        self::assertSame([], $shelf->get('novel')->facts);
        self::assertSame(12, $shelf->get('42')->pages);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badDefinitions(): iterable
    {
        yield 'not a list of keys' => [['rulebook' => 320], 'The book "rulebook" is not a list of keys.'];
        yield 'unknown key' => [['rulebook' => ['pages' => 3, 'page' => 3]], 'The book "rulebook" has an unknown key "page"; it takes "pages" and "facts".'];
        yield 'numeric key' => [['rulebook' => [0 => 3]], 'The book "rulebook" has an unknown key "0"'];
        yield 'pages as text' => [['rulebook' => ['pages' => '320']], 'The pages of the book "rulebook" are an integer.'];
        yield 'facts as text' => [['rulebook' => ['facts' => 'rpg']], 'The facts of the book "rulebook" are a list of names and values.'];
        yield 'fact of a list' => [['rulebook' => ['facts' => ['tags' => ['a']]]], 'The book "rulebook" gives the fact "tags" a value'];
        yield 'bad identifier' => [['my book' => []], 'A book identifier'];
    }

    /**
     * @param array<mixed> $definitions
     */
    #[DataProvider('badDefinitions')]
    public function testItRefusesDefinitionsOutOfShape(array $definitions, string $message): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains($message);

        InMemoryBookShelf::fromArray($definitions);
    }

    public function testNullPagesAreNoPageCount(): void
    {
        self::assertNull(InMemoryBookShelf::fromArray(['novel' => ['pages' => null]])->get('novel')->pages);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Middleware;

#[CoversClass(DbalBookShelf::class)]
final class DbalBookShelfTest extends TestCase
{
    private Connection $connection;

    private DbalBookShelf $shelf;

    protected function setUp(): void
    {
        $this->connection = Database::connection();
        $this->shelf = new DbalBookShelf($this->connection);
    }

    public function testABookIsKeptWithItsPagesAndFacts(): void
    {
        $book = new Book('rulebook', 320, ['system' => 'dnd5e', 'supplement' => false, 'edition' => 5]);
        $this->shelf->save($book);
        $this->shelf->save(new Book('zine'));

        self::assertTrue($this->shelf->has('rulebook'));
        self::assertEquals($book, $this->shelf->get('rulebook'));
        self::assertEquals(new Book('zine'), $this->shelf->get('zine'));
        self::assertSame('{}', $this->connection->fetchOne('SELECT facts FROM '.ReadingTables::BOOKS.' WHERE id = ?', ['zine']));
    }

    public function testABookReplacesTheOneOfItsIdentifier(): void
    {
        $this->shelf->save(new Book('rulebook', 320, ['system' => 'dnd5e']));
        $this->shelf->save(new Book('rulebook', null, ['genre' => 'horror']));

        self::assertEquals(new Book('rulebook', null, ['genre' => 'horror']), $this->shelf->get('rulebook'));
    }

    public function testAnUpdateThatReportsNoRowStillReplacesTheBook(): void
    {
        $middleware = new Middleware();
        $shelf = new DbalBookShelf(Database::connection($middleware));
        $shelf->save(new Book('rulebook', 320));

        $middleware->unmatched('UPDATE '.ReadingTables::BOOKS);
        $shelf->save(new Book('rulebook', 400));

        self::assertSame(400, $shelf->get('rulebook')->pages);
    }

    public function testABookThatIsUpdatedIsNeverInsertedAgain(): void
    {
        $middleware = new Middleware();
        $shelf = new DbalBookShelf(Database::connection($middleware));
        $shelf->save(new Book('rulebook', 320));

        $middleware->lock('INSERT INTO '.ReadingTables::BOOKS);
        $shelf->save(new Book('rulebook', 400));

        self::assertSame(400, $shelf->get('rulebook')->pages);
    }

    public function testARemovedBookIsUnknown(): void
    {
        $this->shelf->save(new Book('rulebook', 320));
        $this->shelf->save(new Book('zine'));
        $this->shelf->remove('rulebook');

        self::assertFalse($this->shelf->has('rulebook'));
        self::assertTrue($this->shelf->has('zine'));
        $this->expectExceptionObject(UnknownBook::named('rulebook'));
        $this->shelf->get('rulebook');
    }

    /**
     * @param non-empty-string $message
     */
    #[DataProvider('damagedFacts')]
    public function testDamagedFactsAreRefused(string $facts, string $message, ?string $previous): void
    {
        $this->connection->insert(ReadingTables::BOOKS, ['id' => 'rulebook', 'pages' => 10, 'facts' => $facts]);

        try {
            $this->shelf->get('rulebook');
            self::fail('The facts are refused.');
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertStringStartsWith($message, $invalidReadingQuest->getMessage());
            self::assertSame($previous, $invalidReadingQuest->getPrevious() instanceof Throwable ? $invalidReadingQuest->getPrevious()::class : null);
        }
    }

    /**
     * @return iterable<string, array{string, non-empty-string, ?class-string}>
     */
    public static function damagedFacts(): iterable
    {
        yield 'not JSON' => ['{', 'The facts of the book "rulebook" are not JSON of one level.', JsonException::class];
        yield 'nested' => ['{"a":{"b":1}}', 'The facts of the book "rulebook" are not JSON of one level.', JsonException::class];
        yield 'a scalar' => ['5', 'The facts of the book "rulebook" are a list of names and values.', null];
        yield 'the reserved unit' => ['{"unit":"pages"}', 'The book "rulebook" cannot set the fact "unit"', null];
        yield 'a number as name' => ['["dnd5e"]', 'The book "rulebook" has a fact named 0', null];
    }
}

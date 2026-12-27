<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use JsonException;
use Override;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\BookShelfInterface;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;

/**
 * The books in `tilttek_reading_book`, through a DBAL connection, for a catalogue the application edits: each book
 * read is checked again as `Book` checks it, its facts as JSON of at most one level. It keeps nothing between two
 * calls.
 */
final readonly class DbalBookShelf implements BookShelfInterface
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function has(string $id): bool
    {
        return false !== $this->connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', ReadingTables::BOOKS, Rows::same('id')), [$id, $id]);
    }

    /**
     * @throws InvalidReadingQuest when the stored book is damaged
     */
    #[Override]
    public function get(string $id): Book
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT id, pages, facts FROM %s WHERE %s', ReadingTables::BOOKS, Rows::same('id')), [$id, $id]);

        if (false === $row) {
            throw UnknownBook::named($id);
        }

        try {
            $facts = json_decode(Rows::text($row['facts']), true, 2, \JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw InvalidReadingQuest::because(\sprintf('The facts of the book "%s" are not JSON of one level.', $id), $jsonException);
        }

        if (!\is_array($facts)) {
            throw InvalidReadingQuest::because(\sprintf('The facts of the book "%s" are a list of names and values.', $id));
        }

        $owner = \sprintf('The book "%s"', $id);

        return new Book(Rows::text($row['id']), Rows::nullableInteger($row['pages']), Book::checkFacts($facts, $owner));
    }

    /**
     * Keeps the book, in place of the one of the same identifier.
     */
    public function save(Book $book): void
    {
        $values = ['pages' => $book->pages, 'facts' => json_encode((object) $book->facts, \JSON_THROW_ON_ERROR)];
        $key = ['id' => $book->id];

        if (0 < $this->connection->update(ReadingTables::BOOKS, $values, $key)) {
            return;
        }

        try {
            $this->connection->insert(ReadingTables::BOOKS, $key + $values);
        } catch (UniqueConstraintViolationException) {
            $this->connection->update(ReadingTables::BOOKS, $values, $key);
        }
    }

    public function remove(string $id): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ReadingTables::BOOKS, Rows::same('id')), [$id, $id]);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;

/**
 * The books held in memory, built once at warm-up from objects or from plain values a configuration holds.
 */
final readonly class InMemoryBookShelf implements BookShelfInterface
{
    public const int MAX_BOOKS = 100_000;

    private const array KEYS = ['pages', 'facts'];

    /** @var array<string, Book> */
    private array $books;

    /**
     * @param iterable<Book> $books
     */
    public function __construct(iterable $books = [])
    {
        $indexed = [];

        foreach ($books as $book) {
            if (isset($indexed[$book->id])) {
                throw InvalidReadingQuest::because(\sprintf('The shelf holds the book "%s" twice.', $book->id));
            }

            if (self::MAX_BOOKS === \count($indexed)) {
                throw InvalidReadingQuest::because(\sprintf('A shelf in memory holds at most %d books.', self::MAX_BOOKS));
            }

            $indexed[$book->id] = $book;
        }

        $this->books = $indexed;
    }

    /**
     * Reads books as a configuration holds them: `['rulebook' => ['pages' => 320, 'facts' => ['system' => 'dnd5e']]]`.
     * A key no book has is refused, so a typing error does not pass silently.
     *
     * @param array<mixed> $definitions
     *
     * @throws InvalidReadingQuest
     */
    public static function fromArray(array $definitions): self
    {
        $books = [];

        foreach ($definitions as $id => $definition) {
            $id = (string) $id;

            if (!\is_array($definition)) {
                throw InvalidReadingQuest::because(\sprintf('The book "%s" is not a list of keys.', $id));
            }

            $unknown = array_diff(array_keys($definition), self::KEYS);

            if ([] !== $unknown) {
                throw InvalidReadingQuest::because(\sprintf('The book "%s" has an unknown key "%s"; it takes "pages" and "facts".', $id, reset($unknown)));
            }

            $pages = $definition['pages'] ?? null;
            $facts = $definition['facts'] ?? [];

            if (null !== $pages && !\is_int($pages)) {
                throw InvalidReadingQuest::because(\sprintf('The pages of the book "%s" are an integer.', $id));
            }

            if (!\is_array($facts)) {
                throw InvalidReadingQuest::because(\sprintf('The facts of the book "%s" are a list of names and values.', $id));
            }

            $books[] = new Book($id, $pages, Book::checkFacts($facts, \sprintf('The book "%s"', $id)));
        }

        return new self($books);
    }

    public function has(string $id): bool
    {
        return isset($this->books[$id]);
    }

    public function get(string $id): Book
    {
        return $this->books[$id] ?? throw UnknownBook::named($id);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Tilttek\ReadingQuests\Exception\UnknownBook;

/**
 * Where the library finds a book by the identifier of its document. The application implements it on its catalogue,
 * or uses `InMemoryBookShelf`.
 */
interface BookShelfInterface
{
    public function has(string $id): bool;

    /**
     * @throws UnknownBook
     */
    public function get(string $id): Book;
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Domain\Repository;

use Closure;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * Where the progress of each reading is kept, by reader, book and reading number. The reader is a resource reference
 * such as `member:44`, the book the identifier of its document.
 */
interface ReadingRepository
{
    /**
     * The latest reading of the book by the reader; null when the reader never opened it.
     */
    public function current(string $reader, string $book): ?StoredReading;

    /**
     * Stores a reading: inserted at version 0, otherwise written only where it is still at its version.
     *
     * @return StoredReading the reading at its new version
     *
     * @throws ReadingConflict when another request stored it first
     */
    public function save(string $reader, string $book, StoredReading $reading): StoredReading;

    /**
     * Runs the work as one unit with the store's writes: the work's writes on the store's connection, the activity
     * journal's among them, are undone when it throws, a refused `save()` included.
     *
     * @template T
     *
     * @param Closure(): T $work
     *
     * @return T
     */
    public function atomically(Closure $work): mixed;
}

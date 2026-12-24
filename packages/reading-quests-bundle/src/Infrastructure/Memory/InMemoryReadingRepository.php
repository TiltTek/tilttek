<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Memory;

use Closure;
use Override;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * The readings in memory, for tests: the same versions and conflicts as the database, emptied between two requests of
 * a worker by `reset()`.
 */
final class InMemoryReadingRepository implements ReadingRepository
{
    /** @var array<string, array<string, array<int, StoredReading>>> by reader, book, then reading number */
    private array $readings = [];

    #[Override]
    public function current(string $reader, string $book): ?StoredReading
    {
        $readings = $this->readings[$reader][$book] ?? [];

        return [] === $readings ? null : $readings[max(array_keys($readings))];
    }

    #[Override]
    public function save(string $reader, string $book, StoredReading $reading): StoredReading
    {
        $stored = $this->readings[$reader][$book][$reading->reading] ?? null;

        if (($stored instanceof StoredReading ? $stored->version : 0) !== $reading->version) {
            throw ReadingConflict::on($reader, $book, $reading->reading);
        }

        $saved = new StoredReading($reading->reading, $reading->progress, $reading->version + 1, $reading->total);
        $this->readings[$reader][$book][$reading->reading] = $saved;

        return $saved;
    }

    /**
     * Runs the work as is: memory has no transaction, and a journal in memory keeps what it was given.
     */
    #[Override]
    public function atomically(Closure $work): mixed
    {
        return $work();
    }

    public function reset(): void
    {
        $this->readings = [];
    }
}

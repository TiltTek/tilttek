<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Override;
use Phil\ReadingProgress\Exception\InvalidProgress;
use Phil\ReadingProgress\Progress;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * The readings in `tilttek_reading_progress`, through a DBAL connection. A new reading is inserted, and a second one of
 * the same number meets the primary key; a known one is updated where it is still at the version it was read at, the
 * version compared in the `UPDATE` itself. A writer that finds another version, a reading taken, a deadlock or a lock
 * held too long writes nothing and throws `ReadingConflict`.
 *
 * The store keeps nothing between two calls: one instance serves every request of a worker.
 */
final readonly class DbalReadingRepository implements ReadingRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws InvalidProgress when the stored progress is damaged
     */
    #[Override]
    public function current(string $reader, string $book): ?StoredReading
    {
        $sql = $this->connection->getDatabasePlatform()->modifyLimitQuery(
            \sprintf('SELECT reading, progress, version, unit, total FROM %s WHERE %s AND %s ORDER BY reading DESC', ReadingTables::READINGS, Rows::same('reader'), Rows::same('book')),
            1,
        );
        $row = $this->connection->fetchAssociative($sql, [$reader, $reader, $book, $book]);

        return false === $row ? null : new StoredReading(Rows::integer($row['reading']), Progress::fromString(Rows::text($row['progress'])), Rows::integer($row['version']), $this->total($row));
    }

    #[Override]
    public function save(string $reader, string $book, StoredReading $reading): StoredReading
    {
        try {
            if (0 === $reading->version) {
                // Before the insertion, whose refusal would end the caller's transaction on PostgreSQL.
                Rows::assertFree($this->connection, ReadingTables::READINGS, Rows::near('reader').' AND book = ? AND reading = ?', [$reader, $reader, $book, $reading->reading]);
                $this->connection->insert(ReadingTables::READINGS, [
                    'reader' => $reader,
                    'book' => $book,
                    'reading' => $reading->reading,
                    'progress' => $reading->progress->toString(),
                    'version' => 1,
                    'unit' => $reading->total?->unit->value,
                    'total' => $reading->total?->amount,
                ]);
            } elseif (1 !== $this->connection->executeStatement(
                \sprintf('UPDATE %s SET progress = ?, unit = ?, total = ?, version = version + 1 WHERE %s AND %s AND reading = ? AND version = ?', ReadingTables::READINGS, Rows::same('reader'), Rows::same('book')),
                [$reading->progress->toString(), $reading->total?->unit->value, $reading->total?->amount, $reader, $reader, $book, $book, $reading->reading, $reading->version],
            )) {
                throw ReadingConflict::on($reader, $book, $reading->reading);
            }
        } catch (UniqueConstraintViolationException|RetryableException $exception) {
            throw ReadingConflict::on($reader, $book, $reading->reading, $exception);
        }

        return new StoredReading($reading->reading, $reading->progress, $reading->version + 1, $reading->total);
    }

    /**
     * Runs the work in a transaction of the connection, which a refused save rolls back.
     */
    #[Override]
    public function atomically(Closure $work): mixed
    {
        return $this->connection->transactional(static fn (): mixed => $work());
    }

    /**
     * Every reading of the reader, by book then reading number.
     *
     * @return iterable<array{book: string, reading: int, progress: Progress, total: ?ReadingTotal}>
     *
     * @throws InvalidProgress when a stored progress is damaged
     */
    public function readingsOf(string $reader): iterable
    {
        $rows = $this->connection->iterateAssociative(
            \sprintf('SELECT book, reading, progress, unit, total FROM %s WHERE %s ORDER BY book, reading', ReadingTables::READINGS, Rows::same('reader')),
            [$reader, $reader],
        );

        foreach ($rows as $row) {
            yield ['book' => Rows::text($row['book']), 'reading' => Rows::integer($row['reading']), 'progress' => Progress::fromString(Rows::text($row['progress'])), 'total' => $this->total($row)];
        }
    }

    /**
     * Deletes every reading of the reader.
     */
    public function eraseReader(string $reader): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ReadingTables::READINGS, Rows::same('reader')), [$reader, $reader]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function total(array $row): ?ReadingTotal
    {
        return null === $row['unit'] ? null : new ReadingTotal(ReadingUnit::from(Rows::text($row['unit'])), Rows::integer($row['total']));
    }
}

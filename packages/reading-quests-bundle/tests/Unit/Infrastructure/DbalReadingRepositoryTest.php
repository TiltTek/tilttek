<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Middleware;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * SQLite in memory, through a middleware that locks a table or counts the statements on demand.
 */
#[CoversClass(DbalReadingRepository::class)]
#[CoversClass(Rows::class)]
final class DbalReadingRepositoryTest extends DbalReadingRepositoryTestCase
{
    public function testALockedTableIsAConflictWithItsCause(): void
    {
        $middleware = new Middleware();
        $repository = new DbalReadingRepository(Database::connection($middleware));
        $saved = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));

        foreach (['INSERT INTO '.ReadingTables::READINGS, 'UPDATE '.ReadingTables::READINGS] as $statement) {
            $middleware->lock($statement);

            try {
                $repository->save(Shelf::READER, Shelf::BOOK, str_starts_with($statement, 'INSERT') ? $saved->next() : $saved->withProgress(Shelf::progressAt(2)));
                self::fail('The table is locked.');
            } catch (ReadingConflict $readingConflict) {
                self::assertInstanceOf(RetryableException::class, $readingConflict->getPrevious());
            }
        }

        self::assertSame([1, 1, 25], [$repository->current(Shelf::READER, Shelf::BOOK)?->reading, $repository->current(Shelf::READER, Shelf::BOOK)?->version, $repository->current(Shelf::READER, Shelf::BOOK)?->progress->furthestPercent]);
    }

    public function testTheCurrentReadingIsTheOnlyRowAsked(): void
    {
        $middleware = new Middleware();
        $repository = new DbalReadingRepository(Database::connection($middleware));
        $first = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(3, true)));
        $repository->save(Shelf::READER, Shelf::BOOK, $first->next());
        $middleware->forget();

        self::assertSame(2, $repository->current(Shelf::READER, Shelf::BOOK)?->reading);
        self::assertCount(1, $middleware->prepared);
        self::assertMatchesRegularExpression('/ORDER BY reading DESC LIMIT 1$/', $middleware->prepared[0]);
    }

    #[Override]
    protected function connection(): Connection
    {
        return Database::connection();
    }
}

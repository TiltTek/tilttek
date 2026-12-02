<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Exception\RetryableException;
use Override;
use Phil\ReadingProgress\Exception\InvalidProgress;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Middleware;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(DbalReadingRepository::class)]
#[CoversClass(Rows::class)]
final class DbalReadingRepositoryTest extends ReadingRepositoryContract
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

    public function testEveryReadingOfAReaderByBookThenNumber(): void
    {
        $connection = Database::connection();
        $repository = new DbalReadingRepository($connection);
        $first = $repository->save(Shelf::READER, 'zine', new StoredReading(1, Shelf::progressAt(3, true)));
        $repository->save(Shelf::READER, 'zine', $first->next());
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $repository->save('member:45', Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));

        $readings = array_map(static fn (array $reading): array => [$reading['book'], $reading['reading'], $reading['progress']->furthestPercent], [...$repository->readingsOf(Shelf::READER)]);

        self::assertSame([[Shelf::BOOK, 1, 25], ['zine', 1, 100], ['zine', 2, 0]], $readings);
        $repository->eraseReader(Shelf::READER);
        self::assertSame([], [...$repository->readingsOf(Shelf::READER)]);
        self::assertNull($repository->current(Shelf::READER, 'zine'));
        self::assertSame(50, $repository->current('member:45', Shelf::BOOK)?->progress->furthestPercent);
    }

    public function testADamagedProgressIsNeverReadAsNotStarted(): void
    {
        $connection = Database::connection();
        $connection->insert(ReadingTables::READINGS, ['reader' => Shelf::READER, 'book' => Shelf::BOOK, 'reading' => 1, 'progress' => '{}', 'version' => 1]);

        $this->expectException(InvalidProgress::class);
        new DbalReadingRepository($connection)->current(Shelf::READER, Shelf::BOOK);
    }

    #[Override]
    protected function repository(): DbalReadingRepository
    {
        return new DbalReadingRepository(Database::connection());
    }
}

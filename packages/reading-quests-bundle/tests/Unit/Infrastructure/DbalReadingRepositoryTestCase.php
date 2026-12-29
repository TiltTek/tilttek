<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Override;
use Phil\ReadingProgress\Exception\InvalidProgress;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * The readings on DBAL against the database of each subclass: SQLite in memory, MySQL and PostgreSQL on their servers.
 */
abstract class DbalReadingRepositoryTestCase extends ReadingRepositoryContract
{
    protected Connection $connection;

    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testAWorkThatThrowsLeavesNoWriteOfTheConnection(): void
    {
        $repository = $this->repository();

        try {
            $repository->atomically(static fn (): array => [
                $repository->save(Shelf::READER, 'zine', new StoredReading(1, Shelf::progressAt(1))),
                $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2), 1)),
            ]);
            self::fail('The second save is refused.');
        } catch (ReadingConflict) {
            self::assertNull($repository->current(Shelf::READER, 'zine'));
            self::assertFalse($this->connection->isTransactionActive());
        }
    }

    public function testEveryReadingOfAReaderByBookThenNumber(): void
    {
        $repository = $this->repository();
        $first = $repository->save(Shelf::READER, 'zine', new StoredReading(1, Shelf::progressAt(3, true), 0, new ReadingTotal(ReadingUnit::Pages, 200)));
        $repository->save(Shelf::READER, 'zine', $first->next());
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $repository->save('member:45', Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));

        $readings = array_map(static fn (array $reading): array => [$reading['book'], $reading['reading'], $reading['progress']->furthestPercent, $reading['total']?->unit, $reading['total']?->amount], [...$repository->readingsOf(Shelf::READER)]);

        self::assertSame([[Shelf::BOOK, 1, 25, null, null], ['zine', 1, 100, ReadingUnit::Pages, 200], ['zine', 2, 0, null, null]], $readings);
        $repository->eraseReader(Shelf::READER);
        self::assertSame([], [...$repository->readingsOf(Shelf::READER)]);
        self::assertNull($repository->current(Shelf::READER, 'zine'));
        self::assertSame(50, $repository->current('member:45', Shelf::BOOK)?->progress->furthestPercent);
    }

    public function testADamagedProgressIsNeverReadAsNotStarted(): void
    {
        $this->connection->insert(ReadingTables::READINGS, ['reader' => Shelf::READER, 'book' => Shelf::BOOK, 'reading' => 1, 'progress' => '{}', 'version' => 1]);

        $this->expectException(InvalidProgress::class);
        $this->repository()->current(Shelf::READER, Shelf::BOOK);
    }

    abstract protected function connection(): Connection;

    #[Override]
    protected function repository(): DbalReadingRepository
    {
        return new DbalReadingRepository($this->connection);
    }
}

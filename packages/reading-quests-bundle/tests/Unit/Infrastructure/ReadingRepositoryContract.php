<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

/**
 * What every repository of readings does: versions, conflicts, the latest reading of a book.
 */
abstract class ReadingRepositoryContract extends TestCase
{
    abstract protected function repository(): ReadingRepository;

    public function testABookNeverOpenedHasNoReading(): void
    {
        self::assertNull($this->repository()->current(Shelf::READER, Shelf::BOOK));
    }

    public function testANewReadingIsStoredAtVersionOne(): void
    {
        $repository = $this->repository();
        $saved = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $current = $repository->current(Shelf::READER, Shelf::BOOK);

        self::assertSame([1, 1], [$saved->reading, $saved->version]);
        self::assertNotNull($current);
        self::assertSame([1, 1, 25], [$current->reading, $current->version, $current->progress->furthestPercent]);
        self::assertSame(Shelf::progressAt(1)->toString(), $current->progress->toString());
    }

    public function testAReadingIsUpdatedAtTheVersionItWasReadAt(): void
    {
        $repository = $this->repository();
        $saved = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $again = $repository->save(Shelf::READER, Shelf::BOOK, $saved->withProgress(Shelf::progressAt(2)));

        self::assertSame(2, $again->version);
        self::assertSame([2, 50], [$repository->current(Shelf::READER, Shelf::BOOK)?->version, $repository->current(Shelf::READER, Shelf::BOOK)?->progress->furthestPercent]);
    }

    public function testTheTotalAReadingStartedWithIsKept(): void
    {
        $repository = $this->repository();
        $pages = new ReadingTotal(ReadingUnit::Pages, 200);
        $minutes = new ReadingTotal(ReadingUnit::Minutes, 0);

        $saved = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1), total: $pages));
        self::assertEquals($pages, $saved->total);
        self::assertEquals($pages, $repository->current(Shelf::READER, Shelf::BOOK)?->total);

        $unmeasured = $repository->save(Shelf::READER, 'zine', new StoredReading(1, Shelf::progressAt(1)));
        self::assertNull($repository->current(Shelf::READER, 'zine')?->total);
        self::assertEquals($minutes, $repository->save(Shelf::READER, 'zine', $unmeasured->withProgress(Shelf::progressAt(2), $minutes))->total);
        self::assertEquals($minutes, $repository->current(Shelf::READER, 'zine')?->total);
    }

    public function testAStaleVersionIsAConflictThatWritesNothing(): void
    {
        $repository = $this->repository();
        $saved = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $repository->save(Shelf::READER, Shelf::BOOK, $saved->withProgress(Shelf::progressAt(2)));

        try {
            $repository->save(Shelf::READER, Shelf::BOOK, $saved->withProgress(Shelf::progressAt(3)));
            self::fail('The version is stale.');
        } catch (ReadingConflict $readingConflict) {
            self::assertSame('The reading 1 of the book "rulebook" by "member:44" was stored by another request first.', $readingConflict->getMessage());
        }

        self::assertSame(50, $repository->current(Shelf::READER, Shelf::BOOK)?->progress->furthestPercent);
    }

    public function testAReadingInsertedTwiceIsAConflict(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));

        $this->expectException(ReadingConflict::class);
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));
    }

    public function testAReadingNeverStoredCannotBeUpdated(): void
    {
        $this->expectException(ReadingConflict::class);
        $this->repository()->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2), 1));
    }

    public function testTheCurrentReadingIsTheLatestOne(): void
    {
        $repository = $this->repository();
        $first = $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(3, true)));
        $repository->save(Shelf::READER, Shelf::BOOK, $first->next());
        $repository->save(Shelf::READER, Shelf::BOOK, $first->withProgress(Shelf::progressAt(3, true)));

        $current = $repository->current(Shelf::READER, Shelf::BOOK);

        self::assertSame([2, 1, false], [$current?->reading, $current?->version, $current?->progress->isStarted()]);
    }

    public function testTheLatestReadingIsTheHighestNumberWhateverTheOrderItWasStoredIn(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(3, Shelf::progressAt(2)));
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(2, Shelf::progressAt(1)));

        self::assertSame([3, 50], [$repository->current(Shelf::READER, Shelf::BOOK)?->reading, $repository->current(Shelf::READER, Shelf::BOOK)?->progress->furthestPercent]);
    }

    public function testTheWorkRunAtomicallyGivesWhatItReturns(): void
    {
        $repository = $this->repository();

        $saved = $repository->atomically(static fn (): StoredReading => $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1))));

        self::assertSame(1, $saved->version);
        self::assertSame(1, $repository->current(Shelf::READER, Shelf::BOOK)?->version);
    }

    public function testReadersAndBooksAreKeptApart(): void
    {
        $repository = $this->repository();
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $repository->save('member:45', Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));
        $repository->save(Shelf::READER, 'other', new StoredReading(1, Shelf::progressAt(3)));

        self::assertSame(25, $repository->current(Shelf::READER, Shelf::BOOK)?->progress->furthestPercent);
        self::assertSame(50, $repository->current('member:45', Shelf::BOOK)?->progress->furthestPercent);
        self::assertSame(75, $repository->current(Shelf::READER, 'other')?->progress->furthestPercent);
        self::assertNull($repository->current('member:45', 'other'));
        self::assertNull($repository->current('MEMBER:44', Shelf::BOOK));
    }
}

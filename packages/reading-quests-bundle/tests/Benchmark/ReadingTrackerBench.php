<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Benchmark;

use Phil\ReadingProgress\Block;
use Phil\ReadingProgress\Document;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuestsBundle\Application\ReadingTracker;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;

/**
 * What a position of reading costs with the reading kept in the database, beside the library's own benchmark of the
 * step itself: on SQLite in memory, a book of 2 000 blocks and 10 000 readings of other readers, the latest reading
 * read, the position and its activities recorded, the reading written at its version. Each revolution moves the
 * reader one block further.
 */
final class ReadingTrackerBench
{
    private readonly ReadingTracker $tracker;

    private readonly Document $document;

    private int $block = 0;

    public function __construct()
    {
        $this->document = new Document('rulebook', array_map(static fn (int $index): Block => new Block('b'.$index, str_repeat('The party rested at the mill. ', 10)), range(0, 1_999)));
        $connection = Database::connection();
        $readings = new DbalReadingRepository($connection);

        $connection->beginTransaction();

        for ($index = 1; $index <= 10_000; ++$index) {
            $readings->save('member:'.$index, 'book-'.($index % 50), StoredReading::first());
        }

        $connection->commit();
        $clock = new MockClock('2026-12-01 10:00:00 UTC');
        $recorder = new ReadingRecorder(new Journal(new InMemoryActivityLog(), $clock), new InMemoryBookShelf([new Book('rulebook', 640)]), new ReadingActivities(ReadingMeasure::pages()));
        $this->tracker = new ReadingTracker($readings, $recorder, $clock);
    }

    public function benchRecordAPosition(): void
    {
        $this->block = ($this->block + 1) % 2_000;
        $this->tracker->record('member:0', $this->document, $this->document->positionAt('b'.$this->block), 1);
    }
}

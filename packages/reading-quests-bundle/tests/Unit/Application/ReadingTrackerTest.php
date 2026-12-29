<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Application;

use DateTimeImmutable;
use Phil\ReadingProgress\ReadingCompleted;
use Phil\ReadingProgress\ReadingStarted;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivityTables;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingVerbs;
use Tilttek\ReadingQuestsBundle\Application\ReadingTracker;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\Exception\StaleReading;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryReadingRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Racing;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Recorder;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingTracker::class)]
#[CoversClass(StaleReading::class)]
final class ReadingTrackerTest extends TestCase
{
    private Journal $journal;

    private MockClock $clock;

    private InMemoryReadingRepository $readings;

    private Recorder $dispatcher;

    protected function setUp(): void
    {
        $this->clock = new MockClock(Shelf::now());
        $this->journal = new Journal(new InMemoryActivityLog(), $this->clock);
        $this->readings = new InMemoryReadingRepository();
        $this->dispatcher = new Recorder();
    }

    public function testAPositionIsStoredCountedAndAnnounced(): void
    {
        $update = $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);
        $stored = $this->readings->current(Shelf::READER, Shelf::BOOK);

        self::assertNotNull($stored);
        self::assertSame([1, 1, 50], [$stored->reading, $stored->version, $stored->progress->furthestPercent]);
        self::assertEquals(Shelf::now(), $stored->progress->updatedAt);
        self::assertSame(100, $update->gained);
        self::assertSame(100, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
        self::assertCount(1, $this->dispatcher->events);
        self::assertInstanceOf(ReadingStarted::class, $this->dispatcher->events[0]);
    }

    public function testTheNextPositionGoesOnFromTheStoredOne(): void
    {
        $tracker = $this->tracker();
        $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(1), 1);

        $this->clock->modify('+1 minute');
        $update = $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);
        $stored = $tracker->current(Shelf::READER, Shelf::BOOK);

        self::assertSame([1, 2, true], [$stored->reading, $stored->version, $stored->progress->isCompleted()]);
        self::assertSame(150, $update->gained);
        self::assertEquals(new DateTimeImmutable('2026-12-01 10:01:00 UTC'), $stored->progress->completedAt);
        self::assertSame([ReadingStarted::class, ReadingCompleted::class], array_map(static fn (object $event): string => $event::class, $this->dispatcher->events));
    }

    public function testByDefaultABookIsFinishedAtItsEndOnly(): void
    {
        new ReadingTracker($this->readings, $this->recorder(), $this->clock)->record(Shelf::READER, Shelf::document(), Shelf::document()->positionAt('b3', 98), 1);

        $stored = $this->readings->current(Shelf::READER, Shelf::BOOK);

        self::assertNotNull($stored);
        self::assertSame([99, false], [$stored->progress->furthestPercent, $stored->progress->isCompleted()]);
    }

    public function testTheCompletionPercentFinishesABookEarlier(): void
    {
        $this->tracker(completionPercent: 75)->record(Shelf::READER, Shelf::document(), Shelf::at(3), 1);

        self::assertTrue($this->readings->current(Shelf::READER, Shelf::BOOK)?->progress->isCompleted());
        self::assertSame(1, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
    }

    public function testWithoutADispatcherNothingIsAnnounced(): void
    {
        $update = new ReadingTracker($this->readings, $this->recorder(), $this->clock)->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);

        self::assertCount(2, $update->update->events);
        self::assertTrue($this->readings->current(Shelf::READER, Shelf::BOOK)?->progress->isCompleted());
    }

    public function testABookTheShelfDoesNotHoldIsRefusedBeforeAnything(): void
    {
        try {
            $this->tracker()->record(Shelf::READER, Shelf::document('other'), Shelf::document('other')->positionAt('b1'), 1);
            self::fail('The book is unknown.');
        } catch (UnknownBook) {
            self::assertNull($this->readings->current(Shelf::READER, 'other'));
            self::assertSame([], $this->dispatcher->events);
        }
    }

    public function testAReaderIsAResourceReference(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->tracker()->record('44', Shelf::document(), Shelf::at(1), 1);
    }

    public function testAConflictStoresNothingAndTheSamePositionAgainCountsOnce(): void
    {
        $racing = new Racing($this->readings);
        $tracker = new ReadingTracker($racing, $this->recorder(), $this->clock, $this->dispatcher);
        $racing->armed = true;

        try {
            $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);
            self::fail('The other request stored the reading first.');
        } catch (ReadingConflict) {
            self::assertSame([], $this->dispatcher->events);
        }

        $again = $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);

        self::assertSame(0, $again->gained);
        self::assertSame(100, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
    }

    public function testARefusedSaveLeavesNoCreditInAJournalOnTheSameConnection(): void
    {
        $connection = Database::connection();

        $schema = ActivityTables::configure($connection->createSchemaManager()->introspectSchema());

        foreach ($connection->getDatabasePlatform()->getCreateTablesSQL([$schema->getTable(ActivityTables::ENTRIES), $schema->getTable(ActivityTables::CHECKPOINTS)]) as $sql) {
            $connection->executeStatement($sql);
        }

        $this->journal = new Journal(new DbalActivityLog($connection, $this->clock), $this->clock);
        $racing = new Racing(new DbalReadingRepository($connection));
        $tracker = new ReadingTracker($racing, $this->recorder(), $this->clock, $this->dispatcher);
        $racing->theirs = new StoredReading(1, Shelf::progressAt(1));

        try {
            $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);
            self::fail('The other request stored the reading first.');
        } catch (ReadingConflict) {
            self::assertSame([], $this->dispatcher->events);
        }

        self::assertSame(0, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
        self::assertSame(25, $tracker->current(Shelf::READER, Shelf::BOOK)->progress->furthestPercent);

        $again = $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);

        self::assertSame(50, $again->gained);
        self::assertSame(50, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
        self::assertSame(2, $tracker->current(Shelf::READER, Shelf::BOOK)->version);
    }

    public function testABookNeverOpenedIsAtItsFirstReading(): void
    {
        $current = $this->tracker()->current(Shelf::READER, Shelf::BOOK);

        self::assertSame([1, 0, false], [$current->reading, $current->version, $current->progress->isStarted()]);
    }

    public function testTheCurrentReadingOfAReaderIsRefusedOutOfShape(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->tracker()->current('44', Shelf::BOOK);
    }

    public function testAFinishedBookIsReadAgainAndCountsAgain(): void
    {
        $tracker = $this->tracker();
        $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);

        $again = $tracker->readAgain(Shelf::READER, Shelf::BOOK);

        self::assertSame([2, 1, false], [$again->reading, $again->version, $again->progress->isStarted()]);
        self::assertSame(2, $tracker->current(Shelf::READER, Shelf::BOOK)->reading);

        $update = $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 2);

        self::assertSame(200, $update->gained);
        self::assertSame(2, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
        self::assertSame(400, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
    }

    public function testAPositionOfAFinishedReadingNeverFinishesTheNextOne(): void
    {
        $tracker = $this->tracker();
        $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);
        $tracker->readAgain(Shelf::READER, Shelf::BOOK);

        $this->dispatcher->events = [];

        foreach ([1, 3] as $reading) {
            try {
                $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), $reading);
                self::fail('A position of the reading '.$reading.' was recorded in the reading 2.');
            } catch (StaleReading $stale) {
                self::assertSame(2, $stale->current);
                self::assertSame(\sprintf('The position is of the reading %d of the book "rulebook" by "member:44", who is at the reading 2.', $reading), $stale->getMessage());
            }
        }

        self::assertFalse($tracker->current(Shelf::READER, Shelf::BOOK)->progress->isStarted());
        self::assertSame(1, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
        self::assertSame([], $this->dispatcher->events);

        self::assertSame(200, $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 2)->gained);
    }

    public function testABookNeverOpenedIsReadUnderTheFirstNumberOnly(): void
    {
        try {
            $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(1), 2);
            self::fail('A position of a second reading was recorded in the first.');
        } catch (StaleReading $staleReading) {
            self::assertSame(1, $staleReading->current);
            self::assertNull($this->readings->current(Shelf::READER, Shelf::BOOK));
        }
    }

    public function testABookReadAgainWhileAPositionIsRecordedIsLeftAsItIs(): void
    {
        $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);
        $first = $this->tracker()->current(Shelf::READER, Shelf::BOOK);
        $racing = new Racing($this->readings);
        $racing->theirs = $first->next();

        $update = new ReadingTracker($racing, $this->recorder(), $this->clock, $this->dispatcher)->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);

        self::assertSame(0, $update->gained);
        $second = $this->tracker()->current(Shelf::READER, Shelf::BOOK);
        self::assertSame([2, 1, false], [$second->reading, $second->version, $second->progress->isStarted()]);
    }

    public function testAListenerThatFailsNeverHoldsTheOtherEvent(): void
    {
        $this->dispatcher->failing = [ReadingStarted::class];

        try {
            $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);
            self::fail('The failure of a listener was hidden.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('The listener of ReadingStarted failed.', $runtimeException->getMessage());
        }

        self::assertSame([ReadingCompleted::class], array_map(static fn (object $event): string => $event::class, $this->dispatcher->events));
        self::assertTrue($this->readings->current(Shelf::READER, Shelf::BOOK)?->progress->isCompleted());
        self::assertSame(200, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
    }

    public function testTheFirstFailureOfTheListenersIsThrown(): void
    {
        $this->dispatcher->failing = [ReadingStarted::class, ReadingCompleted::class];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('The listener of ReadingStarted failed.');

        $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1);
    }

    /**
     * The retry of `doc/recording.md`, where another request went further meanwhile.
     */
    public function testARetryAfterAConflictNeverTakesTheReaderBack(): void
    {
        $racing = new Racing($this->readings);
        $racing->theirs = new StoredReading(1, Shelf::progressAt(3));

        $tracker = new ReadingTracker($racing, $this->recorder(), $this->clock, $this->dispatcher);
        $document = Shelf::document();
        $position = Shelf::at(1);

        try {
            $tracker->record(Shelf::READER, $document, $position, 1);
            self::fail('The other request stored the reading first.');
        } catch (ReadingConflict) {
            if ($document->percentAt($position) >= $tracker->current(Shelf::READER, $document->id)->progress->furthestPercent) {
                $tracker->record(Shelf::READER, $document, $position, 1);
            }
        }

        $progress = $tracker->current(Shelf::READER, Shelf::BOOK)->progress;
        self::assertSame(['b3', 75], [$progress->position?->blockId, $progress->furthestPercent]);
    }

    public function testABookCorrectedWhileItIsReadIsCountedToTheEndOnThePagesItStartedWith(): void
    {
        $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::document()->positionAt('b3', 98), 1);

        // 198 of the 200 pages are read; the last position reaches 198 again once the book has 198.
        $corrected = $this->tracker(pages: 198);
        self::assertSame(2, $corrected->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 1)->gained);

        self::assertTrue($corrected->current(Shelf::READER, Shelf::BOOK)->progress->isCompleted());
        self::assertSame(200, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);

        $corrected->readAgain(Shelf::READER, Shelf::BOOK);
        self::assertSame(198, $corrected->record(Shelf::READER, Shelf::document(), Shelf::at(3, true), 2)->gained);
    }

    public function testAReadingStoredWithoutItsTotalTakesTheOneOfTheDayAndKeepsIt(): void
    {
        $this->readings->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));

        self::assertSame(50, $this->tracker()->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1)->gained);
        self::assertEquals(new ReadingTotal(ReadingUnit::Pages, 200), $this->readings->current(Shelf::READER, Shelf::BOOK)?->total);
        self::assertSame(50, $this->tracker(pages: 100)->record(Shelf::READER, Shelf::document(), Shelf::at(3), 1)->gained);
    }

    public function testABookIsReadAgainOnlyOnceFinished(): void
    {
        $tracker = $this->tracker();

        foreach ([false, true] as $opened) {
            if ($opened) {
                $tracker->record(Shelf::READER, Shelf::document(), Shelf::at(2), 1);
            }

            try {
                $tracker->readAgain(Shelf::READER, Shelf::BOOK);
                self::fail('The book is not finished.');
            } catch (InvalidReadingQuest $invalidReadingQuest) {
                self::assertSame('"member:44" reads the book "rulebook" again once finished.', $invalidReadingQuest->getMessage());
            }
        }

        self::assertSame(1, $tracker->current(Shelf::READER, Shelf::BOOK)->reading);
    }

    public function testReadingAgainNeedsAResourceReference(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->tracker()->readAgain('44', Shelf::BOOK);
    }

    private function tracker(int $completionPercent = 100, int $pages = 200): ReadingTracker
    {
        return new ReadingTracker($this->readings, $this->recorder($pages), $this->clock, $this->dispatcher, $completionPercent);
    }

    private function recorder(int $pages = 200): ReadingRecorder
    {
        return new ReadingRecorder($this->journal, new InMemoryBookShelf([new Book(Shelf::BOOK, $pages)]), new ReadingActivities(ReadingMeasure::pages()));
    }
}

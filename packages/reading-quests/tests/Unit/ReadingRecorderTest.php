<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use Phil\ReadingProgress\Progress;
use Phil\ReadingProgress\ReadingCompleted;
use Phil\ReadingProgress\ReadingStarted;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingUpdate;
use Tilttek\ReadingQuests\ReadingVerbs;
use Tilttek\ReadingQuests\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingRecorder::class)]
#[CoversClass(ReadingUpdate::class)]
final class ReadingRecorderTest extends TestCase
{
    private Journal $journal;

    private ReadingRecorder $recorder;

    protected function setUp(): void
    {
        $this->journal = new Journal(new InMemoryActivityLog(), new MockClock(Shelf::now()));
        $this->recorder = new ReadingRecorder($this->journal, new InMemoryBookShelf([new Book(Shelf::BOOK, 200)]), new ReadingActivities(ReadingMeasure::pages()));
    }

    public function testItRecordsTheProgressAndItsActivities(): void
    {
        $result = $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now());

        self::assertSame(50, $result->update->progress->furthestPercent);
        self::assertInstanceOf(ReadingStarted::class, $result->update->events[0]);
        self::assertCount(2, $result->appended);
        self::assertTrue($result->appended[0]->new);
        self::assertSame(ReadingVerbs::STARTED, $result->appended[0]->entry->activity->verb->value);
        self::assertSame(ReadingVerbs::READ, $result->appended[1]->entry->activity->verb->value);
        self::assertSame(100, $result->gained);
        self::assertSame(100, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
    }

    public function testTheSameStepRecordedTwiceCountsOnce(): void
    {
        $before = Shelf::progressAt(1);
        $first = $this->recorder->record($before, Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now());
        $again = $this->recorder->record($before, Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now());

        self::assertSame(50, $first->gained);
        self::assertFalse($again->appended[0]->new);
        self::assertSame(0, $again->gained);
        self::assertSame(50, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
    }

    public function testTheTotalOfTheReadingComesBackToBeKept(): void
    {
        $first = $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(1), Shelf::now());
        self::assertEquals(new ReadingTotal(ReadingUnit::Pages, 200), $first->total);

        $kept = new ReadingTotal(ReadingUnit::Pages, 400);
        $next = $this->recorder->record($first->update->progress, Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now(), total: $kept);
        self::assertSame($kept, $next->total);
        self::assertSame(100, $next->gained);
    }

    public function testSuccessiveStepsAddUpToTheBook(): void
    {
        $progress = Progress::none();
        $gained = 0;
        $completed = false;

        foreach ([[0, false], [1, false], [2, false], [3, false], [3, true]] as [$block, $end]) {
            $result = $this->recorder->record($progress, Shelf::document(), Shelf::READER, Shelf::at($block, $end), Shelf::now());
            $progress = $result->update->progress;
            $gained += $result->gained;
            $completed = $completed || array_any($result->update->events, static fn (object $event): bool => $event instanceof ReadingCompleted);
        }

        self::assertTrue($completed);
        self::assertSame(200, $gained);
        self::assertSame(200, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
        self::assertSame(1, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
        self::assertSame(1, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::STARTED))->count);
    }

    public function testStartedAndFinishedCountNoAmount(): void
    {
        $result = $this->recorder->record(Shelf::progressAt(3, end: true), Shelf::document(), Shelf::READER, Shelf::at(0), Shelf::now(), reading: 1);

        self::assertSame([], $result->appended);
        self::assertSame(0, $result->gained);
    }

    public function testAReadingAgainCountsAgain(): void
    {
        $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(3, end: true), Shelf::now());
        $again = $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(3, end: true), Shelf::now(), reading: 2);

        self::assertSame(200, $again->gained);
        self::assertSame(400, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::READ))->quantity);
        self::assertSame(2, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
    }

    public function testACompletionPercentIsPassedOn(): void
    {
        $result = $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(3), Shelf::now(), 75);

        self::assertTrue($result->update->progress->isCompleted());
        self::assertSame(200, $result->gained);
    }

    public function testTheDefaultCompletionPercentIsTheWholeBook(): void
    {
        $result = $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::document()->positionAt('b3', 98), Shelf::now());

        self::assertSame(99, $result->update->progress->furthestPercent);
        self::assertFalse($result->update->progress->isCompleted());
        self::assertSame(0, $this->journal->totals(Filter::all()->verbs(ReadingVerbs::FINISHED))->count);
    }

    public function testAnUnknownBookRecordsNothing(): void
    {
        try {
            $this->recorder->record(Progress::none(), Shelf::document('atlas'), Shelf::READER, Shelf::at(0), Shelf::now());
            self::fail('A book off the shelf was recorded.');
        } catch (UnknownBook) {
            self::assertSame(0, $this->journal->totals(Filter::all())->count);
        }
    }

    public function testAPositionOutsideTheJournalWindowIsRefused(): void
    {
        $this->expectException(InvalidActivity::class);

        $this->recorder->record(Progress::none(), Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now()->modify('-31 days'));
    }

    public function testAnUpdateWithoutActivitiesIsEmpty(): void
    {
        $update = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::at(0), Shelf::now());
        $result = new ReadingUpdate($update, new ReadingTotal(ReadingUnit::Pages, 200));

        self::assertSame([], $result->appended);
        self::assertSame(0, $result->gained);
    }
}

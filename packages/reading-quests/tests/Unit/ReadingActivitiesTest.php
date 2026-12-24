<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use Phil\ReadingProgress\Progress;
use Phil\Resource\InvalidResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingVerbs;
use Tilttek\ReadingQuests\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingActivities::class)]
#[CoversClass(ReadingVerbs::class)]
final class ReadingActivitiesTest extends TestCase
{
    private Book $book;

    protected function setUp(): void
    {
        $this->book = new Book(Shelf::BOOK, 200, ['system' => 'dnd5e']);
    }

    private function key(int $reading = 1, string $reader = Shelf::READER): string
    {
        return 'reading:'.hash('sha256', $reader."\n".Shelf::BOOK."\n".$reading);
    }

    public function testItKeepsItsMeasure(): void
    {
        $measure = ReadingMeasure::minutes(250);

        self::assertSame($measure, new ReadingActivities($measure)->measure());
    }

    public function testTheFirstPositionStartsTheBook(): void
    {
        $at = Shelf::now();
        $update = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::at(0), $at);
        $activities = new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, Progress::none(), $update, $at);

        self::assertCount(1, $activities);
        self::assertSame($this->key().':started', $activities[0]->key->value);
        self::assertSame('member:44', $activities[0]->member->toString());
        self::assertSame('book.started', $activities[0]->verb->value);
        self::assertSame('book:rulebook', $activities[0]->object?->toString());
        self::assertSame(1, $activities[0]->quantity);
        self::assertSame(['system' => 'dnd5e'], $activities[0]->context->values);
        self::assertSame($at->getTimestamp(), $activities[0]->occurredAt->getTimestamp());
    }

    public function testGoingFurtherCountsThePagesGained(): void
    {
        $before = Shelf::progressAt(1);
        $at = Shelf::now();
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(2), $at);
        $activities = new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, $before, $update, $at);

        self::assertCount(1, $activities);
        self::assertSame($this->key().':read:pages:100:200', $activities[0]->key->value);
        self::assertSame(ReadingVerbs::READ, $activities[0]->verb->value);
        self::assertSame(50, $activities[0]->quantity);
        self::assertSame(['system' => 'dnd5e', 'unit' => 'pages'], $activities[0]->context->values);
        self::assertSame('book:rulebook', $activities[0]->object?->toString());
        self::assertSame($at->getTimestamp(), $activities[0]->occurredAt->getTimestamp());
    }

    public function testMinutesAreCountedInMinutes(): void
    {
        $before = Shelf::progressAt(1);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(3), Shelf::now());
        $activities = new ReadingActivities(ReadingMeasure::minutes(1))->between(new Book(Shelf::BOOK), Shelf::document(), Shelf::READER, $before, $update, Shelf::now());

        self::assertSame(198, $activities[0]->quantity);
        self::assertSame('minutes', $activities[0]->context->get('unit'));
    }

    public function testGoingBackCountsNothing(): void
    {
        $before = Shelf::progressAt(2);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(1), Shelf::now());

        self::assertSame([], new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, $before, $update, Shelf::now()));
    }

    public function testAPositionThatGainsLessThanAPageCountsNothing(): void
    {
        $before = Shelf::progressAt(1);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::document()->positionAt('b1', 3), Shelf::now());

        self::assertSame(26, $update->progress->furthestPercent);
        self::assertSame([], new ReadingActivities(ReadingMeasure::pages())->between(new Book(Shelf::BOOK, 3), Shelf::document(), Shelf::READER, $before, $update, Shelf::now()));
    }

    public function testFinishingCountsTheRestThenTheBookInOrder(): void
    {
        $at = Shelf::now();
        $update = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::at(3, end: true), $at);
        $activities = new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, Progress::none(), $update, $at);

        self::assertSame(['book.started', 'book.read', 'book.finished'], array_map(static fn (Activity $activity): string => $activity->verb->value, $activities));
        self::assertSame(200, $activities[1]->quantity);
        self::assertSame($this->key().':read:pages:200:200', $activities[1]->key->value);
        self::assertSame($this->key().':finished', $activities[2]->key->value);
        self::assertSame(1, $activities[2]->quantity);
        self::assertSame(['system' => 'dnd5e'], $activities[2]->context->values);
        self::assertSame('book:rulebook', $activities[2]->object?->toString());
        self::assertSame($at->getTimestamp(), $activities[2]->occurredAt->getTimestamp());
    }

    public function testFinishingBelowOneHundredPercentCountsTheWholeBook(): void
    {
        $before = Shelf::progressAt(1);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(3), Shelf::now(), 75);
        $activities = new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, $before, $update, Shelf::now());

        self::assertSame(['book.read', 'book.finished'], array_map(static fn (Activity $activity): string => $activity->verb->value, $activities));
        self::assertSame(150, $activities[0]->quantity);
    }

    public function testTheSameStepGivesTheSameKeys(): void
    {
        $before = Shelf::progressAt(1);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now());
        $activities = new ReadingActivities(ReadingMeasure::pages());

        self::assertTrue($activities->between($this->book, Shelf::document(), Shelf::READER, $before, $update, Shelf::now())[0]->sameGestureAs($activities->between($this->book, Shelf::document(), Shelf::READER, $before, $update, Shelf::now())[0]));
    }

    public function testAReadingIsCountedOnTheTotalItStartedWith(): void
    {
        $before = Shelf::progressAt(1);
        $update = $before->record(Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now());
        $activities = new ReadingActivities(ReadingMeasure::pages())->between(new Book(Shelf::BOOK), Shelf::document(), Shelf::READER, $before, $update, Shelf::now(), total: new ReadingTotal(ReadingUnit::Minutes, 80));

        self::assertCount(1, $activities);
        self::assertSame($this->key().':read:minutes:40:80', $activities[0]->key->value);
        self::assertSame(20, $activities[0]->quantity);
        self::assertSame('minutes', $activities[0]->context->get('unit'));
    }

    public function testTheSameAmountReachedOnAnotherTotalIsAnotherGesture(): void
    {
        $activities = new ReadingActivities(ReadingMeasure::pages());
        $almost = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::document()->positionAt('b3', 98), Shelf::now());
        $finished = $almost->progress->record(Shelf::document(), Shelf::READER, Shelf::at(3, end: true), Shelf::now());

        $before = $activities->between(new Book(Shelf::BOOK, 200), Shelf::document(), Shelf::READER, Progress::none(), $almost, Shelf::now())[1];
        $after = $activities->between(new Book(Shelf::BOOK, 198), Shelf::document(), Shelf::READER, $almost->progress, $finished, Shelf::now())[0];

        self::assertSame([198, 2], [$before->quantity, $after->quantity]);
        self::assertNotSame($before->key->value, $after->key->value);
    }

    public function testAnotherReadingOrReaderGivesOtherKeys(): void
    {
        $update = Progress::none()->record(Shelf::document(), 'member:45', Shelf::at(0), Shelf::now());
        $activities = new ReadingActivities(ReadingMeasure::pages());

        self::assertSame($this->key(2, 'member:45').':started', $activities->between($this->book, Shelf::document(), 'member:45', Progress::none(), $update, Shelf::now(), 2)[0]->key->value);
        self::assertSame($this->key(ReadingActivities::MAX_READINGS, 'member:45').':started', $activities->between($this->book, Shelf::document(), 'member:45', Progress::none(), $update, Shelf::now(), ReadingActivities::MAX_READINGS)[0]->key->value);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function badReadings(): iterable
    {
        yield 'zero' => [0];
        yield 'beyond' => [ReadingActivities::MAX_READINGS + 1];
    }

    #[DataProvider('badReadings')]
    public function testItRefusesAReadingOutOfBounds(int $reading): void
    {
        $update = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::at(0), Shelf::now());

        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A reading is numbered 1 to 1000; %d is not.', $reading));

        new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), Shelf::READER, Progress::none(), $update, Shelf::now(), $reading);
    }

    public function testItRefusesTheBookOfAnotherDocument(): void
    {
        $update = Progress::none()->record(Shelf::document('atlas'), Shelf::READER, Shelf::at(0), Shelf::now());

        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "rulebook" is not the document "atlas".');

        new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document('atlas'), Shelf::READER, Progress::none(), $update, Shelf::now());
    }

    public function testItRefusesAReaderThatIsNotAResourceReference(): void
    {
        $update = Progress::none()->record(Shelf::document(), 'reader44', Shelf::at(0), Shelf::now());

        try {
            new ReadingActivities(ReadingMeasure::pages())->between($this->book, Shelf::document(), 'reader44', Progress::none(), $update, Shelf::now());
            self::fail('A reader without a kind passed.');
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            self::assertSame('The reader "reader44" is not a resource reference such as "member:44".', $invalidReadingQuest->getMessage());
            self::assertInstanceOf(InvalidResource::class, $invalidReadingQuest->getPrevious());
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use Phil\ReadingProgress\Block;
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Progress;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingMeasure::class)]
final class ReadingMeasureTest extends TestCase
{
    public function testPagesCountThePrintedPages(): void
    {
        $measure = ReadingMeasure::pages();

        self::assertSame(ReadingUnit::Pages, $measure->unit);
        self::assertNull($measure->charactersPerMinute);
        self::assertSame(200, $measure->total(new Book(Shelf::BOOK, 200), Shelf::document()));
    }

    public function testPagesNeedAPageCount(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The book "rulebook" has no page count: give it one, or measure in minutes.');

        ReadingMeasure::pages()->total(new Book(Shelf::BOOK), Shelf::document());
    }

    public function testMinutesDivideTheLengthBySpeedRoundedUp(): void
    {
        $book = new Book(Shelf::BOOK);

        self::assertSame(ReadingUnit::Minutes, ReadingMeasure::minutes()->unit);
        self::assertSame(1_000, ReadingMeasure::minutes()->charactersPerMinute);
        self::assertSame(1, ReadingMeasure::minutes()->total($book, Shelf::document()));
        self::assertSame(4, ReadingMeasure::minutes(100)->total($book, Shelf::document()));
        self::assertSame(4, ReadingMeasure::minutes(99)->total($book, Shelf::document()));
        self::assertSame(5, ReadingMeasure::minutes(98)->total($book, Shelf::document()));
        self::assertSame(396, ReadingMeasure::minutes(1)->total($book, Shelf::document()));
        self::assertSame(1, ReadingMeasure::minutes(396)->total($book, Shelf::document()));
        self::assertSame(1, ReadingMeasure::minutes(395 + 1)->total($book, Shelf::document()));
        self::assertSame(2, ReadingMeasure::minutes(395)->total($book, Shelf::document()));
    }

    public function testADocumentWithoutTextCountsNoMinute(): void
    {
        self::assertSame(0, ReadingMeasure::minutes()->total(new Book('gallery'), new Document('gallery', [new Block('figure')])));
    }

    public function testTheSpeedIsBounded(): void
    {
        self::assertSame(1, ReadingMeasure::minutes(1)->charactersPerMinute);
        self::assertSame(100_000, ReadingMeasure::minutes(ReadingMeasure::MAX_CHARACTERS_PER_MINUTE)->charactersPerMinute);

        foreach ([0, ReadingMeasure::MAX_CHARACTERS_PER_MINUTE + 1] as $speed) {
            try {
                ReadingMeasure::minutes($speed);
                self::fail(\sprintf('The speed %d passed.', $speed));
            } catch (InvalidReadingQuest $invalidReadingQuest) {
                self::assertSame(\sprintf('A reading speed is 1 to 100000 characters a minute; %d is not.', $speed), $invalidReadingQuest->getMessage());
            }
        }
    }

    public function testTheAmountReachedFollowsTheFurthestPercentRoundedDown(): void
    {
        $book = new Book(Shelf::BOOK, 202);
        $measure = ReadingMeasure::pages();

        self::assertSame(0, $measure->reached($book, Shelf::document(), Progress::none()));
        self::assertSame(50, $measure->reached($book, Shelf::document(), Shelf::progressAt(1)));
        self::assertSame(101, $measure->reached($book, Shelf::document(), Shelf::progressAt(2)));
        self::assertSame(151, $measure->reached($book, Shelf::document(), Shelf::progressAt(3)));
    }

    public function testTheTotalOfABookSaysItsUnit(): void
    {
        self::assertEquals(new ReadingTotal(ReadingUnit::Pages, 202), ReadingMeasure::pages()->of(new Book(Shelf::BOOK, 202), Shelf::document()));
    }

    public function testACompleteReadingCountsTheWholeBook(): void
    {
        $book = new Book(Shelf::BOOK, 200);
        $completeAtHalf = Progress::none()->record(Shelf::document(), Shelf::READER, Shelf::at(2), Shelf::now(), 50)->progress;

        self::assertSame(50, $completeAtHalf->furthestPercent);
        self::assertSame(200, ReadingMeasure::pages()->reached($book, Shelf::document(), $completeAtHalf));
        self::assertSame(200, ReadingMeasure::pages()->reached($book, Shelf::document(), Shelf::progressAt(3, end: true)));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(StoredReading::class)]
#[CoversClass(ReadingConflict::class)]
final class StoredReadingTest extends TestCase
{
    public function testTheFirstReadingIsNotStartedNorStored(): void
    {
        $first = StoredReading::first();

        self::assertSame([1, 0, false], [$first->reading, $first->version, $first->progress->isStarted()]);
    }

    public function testANewProgressKeepsTheReadingAndItsVersion(): void
    {
        $progress = Shelf::progressAt(2);
        $moved = new StoredReading(3, Shelf::progressAt(1), 7)->withProgress($progress);

        self::assertSame([3, 7, $progress], [$moved->reading, $moved->version, $moved->progress]);
    }

    public function testAReadingKeepsTheTotalItStartedWith(): void
    {
        $started = new ReadingTotal(ReadingUnit::Pages, 200);
        $reading = StoredReading::first()->withProgress(Shelf::progressAt(1), $started);

        self::assertSame($started, $reading->total);
        self::assertSame($started, $reading->withProgress(Shelf::progressAt(2), new ReadingTotal(ReadingUnit::Pages, 198))->total);
        self::assertNull($reading->next()->total);
    }

    public function testTheNextReadingStartsOverUnstored(): void
    {
        $next = new StoredReading(3, Shelf::progressAt(3, true), 7)->next();

        self::assertSame([4, 0, false], [$next->reading, $next->version, $next->progress->isStarted()]);
    }

    public function testTheLastReadingHasNoNext(): void
    {
        $last = new StoredReading(1000, Shelf::progressAt(3, true), 2);

        $this->expectExceptionObject(InvalidReadingQuest::because('A reading is numbered 1 to 1000; 1001 is not.'));
        $last->next();
    }

    #[TestWith([0])]
    #[TestWith([1001])]
    #[TestWith([-1])]
    public function testAReadingIsNumberedOneToAThousand(int $reading): void
    {
        $this->expectExceptionObject(InvalidReadingQuest::because(\sprintf('A reading is numbered 1 to 1000; %d is not.', $reading)));
        new StoredReading($reading, Shelf::progressAt(0));
    }

    public function testAVersionIsNeverNegative(): void
    {
        self::assertSame(0, new StoredReading(1, Shelf::progressAt(0), 0)->version);

        $this->expectExceptionObject(InvalidReadingQuest::because('A stored reading has a version from 0; -1 is not.'));
        new StoredReading(1, Shelf::progressAt(0), -1);
    }

    public function testAConflictNamesTheReadingAndKeepsItsCause(): void
    {
        $cause = new RuntimeException('locked');
        $conflict = ReadingConflict::on('member:44', 'rulebook', 2, $cause);

        self::assertSame('The reading 2 of the book "rulebook" by "member:44" was stored by another request first.', $conflict->getMessage());
        self::assertSame($cause, $conflict->getPrevious());
        self::assertSame(0, $conflict->getCode());
    }
}

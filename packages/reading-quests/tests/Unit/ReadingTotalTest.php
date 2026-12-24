<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingTotal::class)]
final class ReadingTotalTest extends TestCase
{
    public function testTheAmountReachedIsRoundedDownThenWholeOnceComplete(): void
    {
        $total = new ReadingTotal(ReadingUnit::Pages, 202);

        self::assertSame(50, $total->reached(Shelf::progressAt(1)));
        self::assertSame(2_500, new ReadingTotal(ReadingUnit::Pages, 10_000)->reached(Shelf::progressAt(1)));
        self::assertSame(202, $total->reached(Shelf::progressAt(3, end: true)));
        self::assertSame(0, new ReadingTotal(ReadingUnit::Minutes, 0)->reached(Shelf::progressAt(1)));
    }

    public function testAnAmountIsNeverNegative(): void
    {
        $this->expectExceptionObject(InvalidReadingQuest::because('A book counts an amount from 0; -1 is not.'));

        new ReadingTotal(ReadingUnit::Pages, -1);
    }
}

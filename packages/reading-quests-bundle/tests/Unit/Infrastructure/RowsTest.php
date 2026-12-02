<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testAnIntegerAsADriverGivesIt(): void
    {
        self::assertSame(12, Rows::integer(12));
        self::assertSame(12, Rows::integer('12'));
        self::assertSame(-3, Rows::integer('-3'));
        self::assertSame(999_999_999_999_999_999, Rows::integer('999999999999999999'));
        self::assertNull(Rows::nullableInteger(null));
        self::assertSame(7, Rows::nullableInteger('7'));
    }

    #[TestWith(['1.5'])]
    #[TestWith(['abc'])]
    #[TestWith(['1000000000000000000'])]
    #[TestWith(["12\n"])]
    #[TestWith([' 12'])]
    #[TestWith([''])]
    public function testAnythingElseIsNotAnInteger(string $value): void
    {
        $this->expectExceptionObject(InvalidReadingQuest::because('A column of the reading tables holds an integer.'));
        Rows::integer($value);
    }

    public function testAFloatIsNotAnInteger(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        Rows::integer(1.0);
    }

    public function testAText(): void
    {
        self::assertSame('a', Rows::text('a'));
        self::assertNull(Rows::nullableText(null));
        self::assertSame('b', Rows::nullableText('b'));

        $this->expectExceptionObject(InvalidReadingQuest::because('A column of the reading tables holds a text.'));
        Rows::nullableText(5);
    }
}

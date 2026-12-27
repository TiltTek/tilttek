<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testTheValuesOfEveryDriverAreRead(): void
    {
        self::assertSame([5, 5, -5, 999_999_999_999_999_999, null, 7], [Rows::integer(5), Rows::integer('5'), Rows::integer('-5'), Rows::integer(str_repeat('9', 18)), Rows::nullableInteger(null), Rows::nullableInteger('7')]);
        self::assertSame([true, true, true, true, false, false, false, false], array_map(Rows::boolean(...), [true, 1, '1', 't', false, 0, '0', 'f']));
        self::assertSame(['a', 'b', null], [Rows::text('a'), Rows::nullableText('b'), Rows::nullableText(null)]);
        self::assertSame(Result::CooperativeWin, Rows::result('cooperative-win'));
    }

    public function testAMomentIsReadInUtcWhateverTheZoneOfTheServer(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');

        try {
            self::assertSame('2027-03-06T00:00:00.000000+00:00', Rows::moment('2027-03-06 00:00:00', new SQLitePlatform())?->format('Y-m-d\TH:i:s.uP'));
            self::assertSame('2027-03-06 00:00:00 UTC', Rows::utc(new DateTimeImmutable('2027-03-06 09:00'))?->format('Y-m-d H:i:s e'));
        } finally {
            date_default_timezone_set($zone);
        }

        self::assertNull(Rows::moment(null, new SQLitePlatform()));
        self::assertNull(Rows::utc(null));
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        yield 'digits then a letter' => [static fn (): int => Rows::integer('5a'), 'an integer'];
        yield 'digits then a line' => [static fn (): int => Rows::integer("5\n"), 'an integer'];
        yield 'a letter then digits' => [static fn (): int => Rows::integer('a5'), 'an integer'];
        yield 'no integer' => [static fn (): int => Rows::integer(null), 'an integer'];
        yield 'too many digits' => [static fn (): int => Rows::integer(str_repeat('9', 19)), 'an integer'];
        yield 'a word' => [static fn (): bool => Rows::boolean('yes'), 'a boolean'];
        yield 'a number' => [static fn (): string => Rows::text(5), 'a text'];
        yield 'a result' => [static fn (): Result => Rows::result('gone'), 'an unknown result'];
        yield 'a date' => [static fn (): mixed => Rows::moment('soon', new SQLitePlatform()), 'a date'];
    }

    /**
     * @param Closure(): mixed $read
     */
    #[DataProvider('refused')]
    public function testARowWrittenBySomethingElseIsRefused(Closure $read, string $what): void
    {
        $this->expectException(InvalidPlay::class);
        $this->expectExceptionMessageMatches('/holds '.$what.'\.$/');

        $read();
    }
}

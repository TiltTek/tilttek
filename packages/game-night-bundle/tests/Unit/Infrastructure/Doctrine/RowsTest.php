<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\RegistrationStatus;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testTheValuesOfEveryDriverAreRead(): void
    {
        self::assertSame([5, 5, -5, 999_999_999_999_999_999], [Rows::integer(5), Rows::integer('5'), Rows::integer('-5'), Rows::integer(str_repeat('9', 18))]);
        self::assertSame([true, true, true, true, false, false, false, false], array_map(Rows::boolean(...), [true, 1, '1', 't', false, 0, '0', 'f']));
        self::assertSame(['a', 'b', null], [Rows::text('a'), Rows::nullableText('b'), Rows::nullableText(null)]);
        self::assertSame([NightStatus::Cancelled, RegistrationStatus::Waitlisted], [Rows::night(NightStatus::Cancelled->value), Rows::registration(RegistrationStatus::Waitlisted->value)]);
    }

    public function testAMomentIsReadInUtcWhateverTheZoneOfTheServer(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');

        try {
            self::assertSame('2027-03-06T00:00:00.000000+00:00', Rows::moment('2027-03-06 00:00:00', new SQLitePlatform())->format('Y-m-d\TH:i:s.uP'));
            self::assertSame('2027-03-06 00:00:00 UTC', Rows::utc(new DateTimeImmutable('2027-03-06 09:00'))->format('Y-m-d H:i:s e'));
        } finally {
            date_default_timezone_set($zone);
        }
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
        yield 'a status of a night' => [static fn (): NightStatus => Rows::night('gone'), 'an unknown status'];
        yield 'a status of a sign-up' => [static fn (): RegistrationStatus => Rows::registration('gone'), 'an unknown status'];
        yield 'a date' => [static fn (): mixed => Rows::moment('soon', new SQLitePlatform()), 'a date'];
    }

    /**
     * @param Closure(): mixed $read
     */
    #[DataProvider('refused')]
    public function testARowWrittenBySomethingElseIsRefused(Closure $read, string $what): void
    {
        $this->expectException(InvalidNight::class);
        $this->expectExceptionMessageMatches('/holds '.$what.'\.$/');

        $read();
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testTheValuesOfEveryDriverAreRead(): void
    {
        self::assertSame([5, 5, -5], [Rows::integer(5), Rows::integer('5'), Rows::integer('-5')]);
        self::assertSame([true, true, true, true, false, false, false, false], array_map(Rows::boolean(...), [true, 1, '1', 't', false, 0, '0', 'f']));
        self::assertSame(['a', 'b', null], [Rows::text('a'), Rows::nullableText('b'), Rows::nullableText(null)]);
        self::assertSame([SessionStatus::Held, Reply::AbsentLate], [Rows::status('held'), Rows::reply('absent-late')]);
        self::assertSame('FREQ=WEEKLY', (string) Rows::rule('FREQ=WEEKLY'));
    }

    public function testAMomentIsReadInUtcWhateverTheZoneOfTheServer(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');

        try {
            $moment = Rows::moment('2027-03-06 00:00:00', new SQLitePlatform(), 'America/Toronto');

            self::assertSame('2027-03-05T19:00:00.000000-05:00', $moment->format('Y-m-d\TH:i:s.uP'));
            self::assertSame('UTC', Rows::moment('2027-03-06 00:00:00', new SQLitePlatform())->getTimezone()->getName());
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testAMomentIsRoundedToTheSecondOfTheWindow(): void
    {
        $whole = new DateTimeImmutable('2027-03-05 19:00:00-05:00');
        $late = $whole->modify('+1 microsecond');

        self::assertSame(['2027-03-06T00:00:00', '2027-03-06T00:00:01'], [Rows::second($whole)->format('Y-m-d\TH:i:s'), Rows::second($late)->format('Y-m-d\TH:i:s')]);
        self::assertSame(['20270306T000000Z', '+00:00'], [Rows::stamp($late), Rows::kept($whole)->format('P')]);
    }

    public function testARowWrittenBySomethingElseIsRefused(): void
    {
        $platform = new SQLitePlatform();

        foreach ([
            'an integer' => [static fn (): int => Rows::integer('5a'), static fn (): int => Rows::integer("5\n"), static fn (): int => Rows::integer('a5'), static fn (): int => Rows::integer(null), static fn (): int => Rows::integer(str_repeat('9', 19))],
            'a boolean' => [static fn (): bool => Rows::boolean('yes')],
            'a text' => [static fn (): string => Rows::text(5)],
            'an unknown status' => [static fn (): SessionStatus => Rows::status('gone')],
            'an unknown one' => [static fn (): Reply => Rows::reply('maybe')],
            'a recurrence rule' => [static fn (): mixed => Rows::rule('FREQ=NEVER')],
            'a date' => [static fn (): mixed => Rows::moment('soon', $platform)],
            'a time zone' => [static fn (): mixed => Rows::moment('2027-03-06 00:00:00', $platform, 'Mars/Base')],
        ] as $what => $reads) {
            foreach ($reads as $read) {
                try {
                    $read();
                    self::fail($what);
                } catch (InvalidSchedule $refused) {
                    self::assertStringEndsWith($what.'.', $refused->getMessage());
                }
            }
        }
    }
}

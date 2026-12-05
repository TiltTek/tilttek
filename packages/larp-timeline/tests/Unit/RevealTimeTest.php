<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Text;

#[CoversClass(RevealTime::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class RevealTimeTest extends TestCase
{
    public function testAWallTimeIsReadInTheZoneOfTheEvent(): void
    {
        $reveal = RevealTime::at('2027-07-14 20:00', 'America/Toronto');

        self::assertSame('2027-07-15T00:00:00Z', $reveal->toString());
        self::assertSame('America/Toronto', $reveal->zone);
        self::assertSame('2027-07-14 20:00:00 EDT', $reveal->local()->format('Y-m-d H:i:s T'));
        self::assertSame('UTC', $reveal->instant->getTimezone()->getName());
        self::assertSame('2027-07-14T20:00:05Z', RevealTime::at('2027-07-14 20:00:05', 'UTC')->toString());
    }

    public function testAWallTimeTheClocksSkipIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('The wall time 2027-03-14 02:30 does not exist in America/Toronto: the clocks skip it.');

        RevealTime::at('2027-03-14 02:30', 'America/Toronto');
    }

    public function testAWallTimeSeenTwiceIsTheFirst(): void
    {
        self::assertSame('2027-11-07T05:30:00Z', RevealTime::at('2027-11-07 01:30', 'America/Toronto')->toString());
        self::assertSame('2027-11-07T07:00:00Z', RevealTime::at('2027-11-07 02:00', 'America/Toronto')->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedWallTimes(): iterable
    {
        yield 'a date only' => ['2027-07-14'];
        yield 'a day that does not exist' => ['2027-02-30 10:00'];
        yield 'an hour that does not exist' => ['2027-07-14 24:00'];
        yield 'a T' => ['2027-07-14T20:00'];
        yield 'an offset' => ['2027-07-14 20:00:00+02:00'];
        yield 'one digit' => ['2027-7-14 20:00:00'];
        yield 'empty' => [''];
    }

    #[DataProvider('refusedWallTimes')]
    public function testAWallTimeOutOfItsShapeIsRefused(string $wallTime): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains('is not a wall time: write Y-m-d H:i or Y-m-d H:i:s.');

        RevealTime::at($wallTime, 'UTC');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedZones(): iterable
    {
        yield 'an abbreviation' => ['EST', '"EST" is not a region of the time zone database: name one, as America/Toronto, or UTC.'];
        yield 'an offset' => ['+02:00', '"+02:00" is not a region of the time zone database: name one, as America/Toronto, or UTC.'];
        yield 'Zulu' => ['Z', '"Z" is not a region of the time zone database: name one, as America/Toronto, or UTC.'];
        yield 'unknown' => ['Middle/Earth', '"Middle/Earth" is not a time zone: name a region of the time zone database, or UTC.'];
    }

    #[DataProvider('refusedZones')]
    public function testAZoneThatIsNotARegionIsRefused(string $zone, string $message): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains($message);

        RevealTime::at('2027-07-14 20:00', $zone);
    }

    public function testAZoneIsCheckedOnEveryWayIn(): void
    {
        foreach ([static fn (): RevealTime => RevealTime::of(new DateTimeImmutable(), 'EST'), static fn (): RevealTime => RevealTime::fromString('2027-07-14T20:00:00Z', 'EST')] as $build) {
            try {
                $build();
                self::fail('An abbreviation was accepted.');
            } catch (InvalidLarpTimeline $exception) {
                self::assertStringContainsString('"EST" is not a region', $exception->getMessage());
            }
        }
    }

    public function testAnInstantIsKeptToTheSecond(): void
    {
        $reveal = RevealTime::of(new DateTimeImmutable('2027-07-14 20:00:00.750 +02:00'), 'Europe/Paris');

        self::assertSame('2027-07-14T18:00:00Z', $reveal->toString());
        self::assertSame('Europe/Paris', $reveal->zone);
        self::assertSame('2027-07-14 20:00', $reveal->local()->format('Y-m-d H:i'));
        self::assertSame('000000', $reveal->instant->format('u'));
        self::assertSame('UTC', $reveal->instant->getTimezone()->getName());
    }

    public function testAMomentInUtcReadsBack(): void
    {
        $reveal = RevealTime::fromString('2027-07-14T18:00:00Z', 'America/Toronto');

        self::assertSame('2027-07-14T18:00:00Z', $reveal->toString());
        self::assertSame('2027-07-14 14:00', $reveal->local()->format('Y-m-d H:i'));
        self::assertSame('UTC', RevealTime::fromString('2027-07-14T18:00:00Z')->zone);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedMoments(): iterable
    {
        yield 'no Z' => ['2027-07-14T18:00:00'];
        yield 'an offset' => ['2027-07-14T18:00:00+00:00'];
        yield 'a day that does not exist' => ['2027-02-30T18:00:00Z'];
        yield 'a space' => ['2027-07-14 18:00:00Z'];
    }

    #[DataProvider('refusedMoments')]
    public function testAMomentOutOfItsShapeIsRefused(string $text): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains('is not a moment in UTC');

        RevealTime::fromString($text);
    }

    public function testARevealIsDueFromItsSecond(): void
    {
        $reveal = RevealTime::fromString('2027-07-14T18:00:00Z');

        self::assertFalse($reveal->isDueAt(new DateTimeImmutable('2027-07-14 17:59:59 UTC')));
        self::assertTrue($reveal->isDueAt(new DateTimeImmutable('2027-07-14 18:00:00 UTC')));
        self::assertTrue($reveal->isDueAt(new DateTimeImmutable('2027-07-14 14:00:01 America/Toronto')));
    }

    public function testRevealsAreOrdered(): void
    {
        $early = RevealTime::fromString('2027-07-14T18:00:00Z');
        $late = RevealTime::fromString('2027-07-14T18:00:01Z');

        self::assertTrue($early->isBefore($late));
        self::assertFalse($late->isBefore($early));
        self::assertFalse($early->isBefore($early));
    }
}

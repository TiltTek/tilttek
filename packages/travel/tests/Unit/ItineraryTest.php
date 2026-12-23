<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Itinerary;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Route;
use Tilttek\Travel\SharedStretch;

#[CoversClass(Itinerary::class)]
#[CoversClass(SharedStretch::class)]
final class ItineraryTest extends TestCase
{
    public function testItPlacesEachStopAlongTheRoute(): void
    {
        $caravan = $this->caravan();

        self::assertSame(['village', 'ford', 'mill', 'pass'], $caravan->places);
        self::assertSame([0, 5_000, 12_000, 21_000], $caravan->positions);
        self::assertSame(['pass', 'mill', 'ford', 'village'], $caravan->reversed()->places);
        self::assertSame([0, 9_000, 16_000, 21_000], $caravan->reversed()->positions);
    }

    public function testTwoJourneysShareTheStretchTravelledInOppositeWays(): void
    {
        $other = new Itinerary(['port', 'mill', 'ford', 'mine'], Route::of(new Leg('road', 3_000), new Leg('forest', 7_000), new Leg('hills', 4_000)));

        self::assertEquals(
            [new SharedStretch(['ford', 'mill'], 5_000, 12_000, 3_000, 10_000, false)],
            $this->caravan()->sharedWith($other),
        );
        self::assertSame(7_000, $this->caravan()->sharedWith($other)[0]->metres);
        self::assertEquals(
            [new SharedStretch(['mill', 'ford'], 3_000, 10_000, 5_000, 12_000, false)],
            $other->sharedWith($this->caravan()),
        );
    }

    public function testAPlaceWhereTheJourneysOnlyCrossIsNoStretch(): void
    {
        $other = new Itinerary(['port', 'ford', 'mine'], Route::of(new Leg('road', 5_000), new Leg('forest', 7_000)));

        self::assertSame([], $this->caravan()->sharedWith($other));
    }

    #[TestWith(['road', 7_000])]
    #[TestWith(['forest', 7_001])]
    public function testAnotherRoadBetweenTheSamePlacesIsNotShared(string $terrain, int $metres): void
    {
        self::assertSame([], $this->caravan()->sharedWith(new Itinerary(['ford', 'mill'], Route::of(new Leg($terrain, $metres)))));
    }

    public function testLegsSharedInARowMakeOneStretch(): void
    {
        $caravan = $this->caravan();

        self::assertEquals([new SharedStretch($caravan->places, 0, 21_000, 0, 21_000, true)], $caravan->sharedWith($caravan));
        self::assertEquals([new SharedStretch($caravan->places, 0, 21_000, 0, 21_000, false)], $caravan->sharedWith($caravan->reversed()));

        $late = new Itinerary(['mine', 'ford', 'mill', 'pass'], Route::of(new Leg('hills', 4_000), new Leg('forest', 7_000), new Leg('mountains', 9_000)));

        self::assertEquals([new SharedStretch(['ford', 'mill', 'pass'], 5_000, 21_000, 4_000, 20_000, true)], $caravan->sharedWith($late));
        self::assertEquals([new SharedStretch(['ford', 'mill', 'pass'], 5_000, 21_000, 0, 16_000, false)], $caravan->sharedWith($late->reversed()));
    }

    public function testAStretchTravelledSeveralTimesIsGivenEachTimeInOrder(): void
    {
        $there = new Leg('road', 1_000);
        $patrol = new Itinerary(['gate', 'tower', 'gate', 'tower'], Route::of($there, $there, $there));
        $messenger = new Itinerary(['gate', 'tower'], Route::of($there));

        self::assertEquals([
            new SharedStretch(['gate', 'tower'], 0, 1_000, 0, 1_000, true),
            new SharedStretch(['tower', 'gate'], 1_000, 2_000, 0, 1_000, false),
            new SharedStretch(['gate', 'tower'], 2_000, 3_000, 0, 1_000, true),
        ], $patrol->sharedWith($messenger));
        self::assertEquals([
            new SharedStretch(['gate', 'tower'], 0, 1_000, 0, 1_000, true),
            new SharedStretch(['gate', 'tower'], 0, 1_000, 1_000, 2_000, false),
            new SharedStretch(['gate', 'tower'], 0, 1_000, 2_000, 3_000, true),
        ], $messenger->sharedWith($patrol));
    }

    /**
     * @param list<string> $places
     */
    #[TestWith([['village', 'ford'], 'An itinerary of 2 legs joins 3 places, not 2.'])]
    #[TestWith([['village', 'ford', 'mill', 'pass'], 'An itinerary of 2 legs joins 3 places, not 4.'])]
    #[TestWith([['village', 'ford', 'ford'], 'A leg joins two different places, not "ford" to itself.'])]
    #[TestWith([['village', 'The Ford', 'mill'], 'A place is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.'])]
    public function testItRefusesPlacesThatDoNotFitTheRoute(array $places, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new Itinerary($places, Route::of(new Leg('road', 5_000), new Leg('forest', 7_000)));
    }

    private function caravan(): Itinerary
    {
        return new Itinerary(
            ['start' => 'village', 'ford', 'mill', 'pass'],
            Route::of(new Leg('road', 5_000), new Leg('forest', 7_000), new Leg('mountains', 9_000)),
        );
    }
}

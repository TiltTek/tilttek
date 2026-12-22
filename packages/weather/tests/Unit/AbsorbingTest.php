<?php

declare(strict_types=1);

namespace Tilttek\Weather\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Weather\AbsorbingCondition;
use Tilttek\Weather\Climates;
use Tilttek\Weather\Condition;
use Tilttek\Weather\Season;
use Tilttek\Weather\SeasonalClimate;
use Tilttek\Weather\Weather;
use Tilttek\Weather\WeatherState;
use Tilttek\Weather\WeatherTable;
use Tilttek\Weather\Zone;

#[CoversClass(WeatherTable::class)]
#[CoversClass(AbsorbingCondition::class)]
final class AbsorbingTest extends TestCase
{
    public function testARainWhoseNeighboursTheSeasonDoesNotBringNeverEnds(): void
    {
        $climates = $this->climates(['clear' => 5, 'rain' => 5]);

        self::assertEquals([
            new AbsorbingCondition('plain', 'autumn', 'clear', ['fair', 'fog']),
            new AbsorbingCondition('plain', 'autumn', 'rain', ['fair', 'storm', 'fog']),
        ], WeatherTable::absorbing($climates));

        $days = new Weather($climates)->forecast(new WeatherState('plain', 'autumn', 'rain', 10), 50, 'endless')->days;
        self::assertSame(['rain'], array_values(array_unique(array_column($days, 'condition'))));
    }

    public function testAWayOutClearsTheWarning(): void
    {
        self::assertSame([], WeatherTable::absorbing($this->climates(['clear' => 5, 'fair' => 1, 'rain' => 5])));
    }

    public function testASeasonOfASingleConditionNeverChanges(): void
    {
        self::assertEquals([new AbsorbingCondition('plain', 'autumn', 'fog', ['clear', 'fair', 'rain', 'storm'])], WeatherTable::absorbing($this->climates(['fog' => 1])));
    }

    public function testAnAbsorbingConditionNothingTurnsInto(): void
    {
        self::assertEquals([new AbsorbingCondition('plain', 'autumn', 'fog', [])], WeatherTable::absorbing($this->climates(['fair' => 1, 'rain' => 1, 'fog' => 1])));
    }

    public function testTheShippedClimatesHaveNone(): void
    {
        self::assertSame([], WeatherTable::absorbing(Climates::default()));
    }

    /**
     * Clear skies, fair, rain and a storm, each next to the one before; fog next to none.
     *
     * @param array<string, int> $weights
     */
    private function climates(array $weights): Climates
    {
        return new Climates(
            ['en'],
            [
                new Condition('clear', ['en' => 'clear'], neighbours: ['fair']),
                new Condition('fair', ['en' => 'fair'], neighbours: ['rain']),
                new Condition('rain', ['en' => 'rain'], neighbours: ['storm']),
                new Condition('storm', ['en' => 'storm']),
                new Condition('fog', ['en' => 'fog']),
            ],
            [new Season('autumn', ['en' => 'autumn'])],
            [new Zone('plain', ['en' => 'plain'], [new SeasonalClimate('autumn', 0, 20, $weights)])],
        );
    }
}

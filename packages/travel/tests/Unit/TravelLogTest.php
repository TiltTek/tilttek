<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Journey;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\Planner;
use Tilttek\Travel\Route;
use Tilttek\Travel\StandardRules;
use Tilttek\Travel\TravelLog;

#[CoversClass(TravelLog::class)]
final class TravelLogTest extends TestCase
{
    public function testANewLogStandsAtTheDeparture(): void
    {
        $journey = $this->journey();
        $log = TravelLog::of($journey);

        self::assertSame($journey, $log->journey);
        self::assertSame([], $log->playedStages());
        self::assertSame($journey->stages[0], $log->next());
        self::assertSame(2_000, $log->fictionalNow());
        self::assertNull($log->firstPlayedAt());
        self::assertNull($log->lastPlayedAt());
        self::assertNull($log->playedAt(1));
        self::assertSame(0, $log->realSeconds());
        self::assertFalse($log->isOver());
    }

    public function testFictionalAndRealTimeAdvanceApart(): void
    {
        $journey = $this->journey();
        $evening = new DateTimeImmutable('2026-12-09 19:00:00 America/Toronto');
        $break = new DateTimeImmutable('2026-12-09 19:45:00 America/Toronto');
        $later = new DateTimeImmutable('2026-12-09 20:30:00 America/Toronto');

        $log = TravelLog::of($journey)->played($evening)->played($break)->played($later);

        self::assertSame(\array_slice($journey->stages, 0, 3), $log->playedStages());
        self::assertSame($journey->stages[2]->endsAt, $log->fictionalNow());
        self::assertSame(2_000 + 3 * 1_440, $log->fictionalNow());
        self::assertSame($evening, $log->firstPlayedAt());
        self::assertSame($later, $log->lastPlayedAt());
        self::assertSame($break, $log->playedAt(2));
        self::assertSame($later, $log->playedAt(3));
        self::assertNull($log->playedAt(4));
        self::assertSame(5_400, $log->realSeconds());
        self::assertSame(0, TravelLog::of($journey)->played($evening)->realSeconds());
        self::assertSame($evening, TravelLog::of($journey)->played($evening)->played($evening)->lastPlayedAt());
        self::assertSame($journey->stages[3], $log->next());
    }

    public function testTheLogIsOverWhenEveryStageIsPlayed(): void
    {
        $journey = $this->journey();
        $at = new DateTimeImmutable('2026-12-09 19:00:00 UTC');
        $log = TravelLog::of($journey);

        for ($played = 0; $played < \count($journey->stages); ++$played) {
            self::assertFalse($log->isOver());
            $log = $log->played($at);
        }

        self::assertTrue($log->isOver());
        self::assertNull($log->next());
        self::assertSame($journey->endsAt(), $log->fictionalNow());

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('Every stage of the journey is already played.');
        $log->played($at);
    }

    public function testAStageIsNotPlayedBeforeThePreviousOne(): void
    {
        $log = TravelLog::of($this->journey())->played(new DateTimeImmutable('2026-12-09 19:00:00 UTC'));

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIsOrContains('A stage is played at or after the stage before it, in real time.');
        $log->played(new DateTimeImmutable('2026-12-09 18:59:59 UTC'));
    }

    public function testPlayingAStageLeavesTheLogAsItWas(): void
    {
        $log = TravelLog::of($this->journey());

        $log->played(new DateTimeImmutable('2026-12-09 19:00:00 UTC'));

        self::assertSame([], $log->playedStages());
    }

    private function journey(): Journey
    {
        return new Planner(StandardRules::rules())->plan(Route::of(new Leg('road', 150_000)), StandardRules::onFoot(), Pace::Normal, 'sunday-game', startsAt: 2_000);
    }
}

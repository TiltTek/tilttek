<?php

declare(strict_types=1);

namespace Tilttek\MiniGames\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\GameEngine\Exception\SeedWithheld;
use Tilttek\GameEngine\LogHeader;
use Tilttek\GameEngine\Randomness;
use Tilttek\GameEngine\Store\InMemoryLogStore;
use Tilttek\GameEngine\Tables;
use Tilttek\MiniGames\DailyGames;
use Tilttek\MiniGames\DailySeed;
use Tilttek\MiniGames\DailySeedDisclosure;
use Tilttek\MiniGames\Day;
use Tilttek\MiniGames\Game\BullsAndCows;
use Tilttek\MiniGames\MiniGames;

#[CoversClass(DailySeedDisclosure::class)]
final class DailySeedDisclosureTest extends TestCase
{
    use ClockSensitiveTrait;

    private const string SECRET = 'a secret of the site, 32 bytes or more';

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-11-24T23:30:00-05:00');
    }

    public function testTheLogOfADailyTableIsWithheldUntilItsDayIsOverForEveryReaderOfTheTables(): void
    {
        $games = new MiniGames(new BullsAndCows());
        $tables = new Tables($games->games(), new InMemoryLogStore(), disclosure: $this->disclosure());
        $daily = new DailyGames($tables, $games, new DailySeed(self::SECRET));
        $day = Day::fromString('2026-11-24');
        $table = DailyGames::tableId('bulls-and-cows', $day, 'u-1');
        $daily->start('bulls-and-cows', $day, 'u-1');
        $secret = $tables->state($table)->data['secret'];
        self::assertIsString($secret);
        $daily->play('bulls-and-cows', $day, 'u-1', BullsAndCows::GUESS, ['guess' => $secret]);

        try {
            $tables->finishedLog($table);
            self::fail('The seed of the day was shown to a reader of the tables while the day goes on.');
        } catch (SeedWithheld $seedWithheld) {
            self::assertSame('The seed of the table "daily:bulls-and-cows:2026-11-24:u-1" is shared with tables that may still be played: its log stays secret for now.', $seedWithheld->getMessage());
        }

        $this->now = new DateTimeImmutable('2026-11-25T00:00:00-05:00');
        self::assertSame(new DailySeed(self::SECRET)->for('bulls-and-cows', $day), $tables->finishedLog($table)->header->seed);
    }

    public function testTheDayIsCountedInTheTimezoneGiven(): void
    {
        $header = $this->header('daily:bulls-and-cows:2026-11-24:u-1', 'bulls-and-cows', '2026-11-24');
        $this->now = new DateTimeImmutable('2026-11-25T03:00:00+00:00');

        self::assertFalse($this->disclosure()->mayShow($header));
        self::assertTrue(new DailySeedDisclosure(new DailySeed(self::SECRET), new DateTimeZone('UTC'), fn (): DateTimeImmutable => $this->now)->mayShow($header));
    }

    public function testATableBeforeItsDayIsWithheld(): void
    {
        self::assertFalse($this->disclosure()->mayShow($this->header('daily:bulls-and-cows:2026-11-25:u-1', 'bulls-and-cows', '2026-11-25')));
        self::assertTrue($this->disclosure()->mayShow($this->header('daily:bulls-and-cows:2026-11-23:u-1', 'bulls-and-cows', '2026-11-23')));
    }

    public function testOtherTablesAreLeftToTheEngine(): void
    {
        $seed = new DailySeed(self::SECRET)->for('bulls-and-cows', Day::fromString('2026-11-24'));

        foreach ([
            new LogHeader('table:1', 'bulls-and-cows', '1', $seed, ['u-1'], [], 0, 0),
            new LogHeader('daily:bulls-and-cows:2026-11-24:u-1', 'bulls-and-cows', '1', Randomness::seed(), ['u-1'], [], 0, 0),
            new LogHeader('daily:higher-or-lower:2026-11-24:u-1', 'bulls-and-cows', '1', $seed, ['u-1'], [], 0, 0),
            new LogHeader('daily:bulls-and-cows:2026-13-24:u-1', 'bulls-and-cows', '1', $seed, ['u-1'], [], 0, 0),
            new LogHeader('xdaily:bulls-and-cows:2026-11-24:u-1', 'bulls-and-cows', '1', $seed, ['u-1'], [], 0, 0),
        ] as $header) {
            self::assertTrue($this->disclosure()->mayShow($header), $header->gameId);
        }
    }

    public function testTheGlobalClockIsTheDefault(): void
    {
        $disclosure = new DailySeedDisclosure(new DailySeed(self::SECRET), new DateTimeZone('UTC'));
        $header = $this->header('daily:bulls-and-cows:2026-11-24:u-1', 'bulls-and-cows', '2026-11-24');

        self::mockTime(new DateTimeImmutable('2026-11-24T23:59:59Z'));
        self::assertFalse($disclosure->mayShow($header));
        self::assertTrue($disclosure->mayShow($this->header('daily:bulls-and-cows:2026-01-01:u-1', 'bulls-and-cows', '2026-01-01')));

        self::mockTime(new DateTimeImmutable('2026-11-25T00:00:00Z'));
        self::assertTrue($disclosure->mayShow($header));
    }

    private function disclosure(): DailySeedDisclosure
    {
        return new DailySeedDisclosure(new DailySeed(self::SECRET), new DateTimeZone('America/Toronto'), fn (): DateTimeImmutable => $this->now);
    }

    private function header(string $gameId, string $game, string $day): LogHeader
    {
        return new LogHeader($gameId, $game, '1', new DailySeed(self::SECRET)->for($game, Day::fromString($day)), ['u-1'], [], 0, 0);
    }
}

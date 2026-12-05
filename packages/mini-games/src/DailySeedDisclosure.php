<?php

declare(strict_types=1);

namespace Tilttek\MiniGames;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Symfony\Component\Clock\Clock;
use Tilttek\GameEngine\Contract\SeedDisclosure;
use Tilttek\GameEngine\LogHeader;
use Tilttek\MiniGames\Exception\InvalidMiniGame;

/**
 * Withholds the seed of a daily table until its day is over, for every reader of the engine's `Tables`: every player
 * of a day shares the seed, and it would tell the draws of the tables still played. A table is withheld when its
 * identifier is one `DailyGames::tableId()` writes and its seed is the one `DailySeed` gives its game and day; any
 * other table is left to the engine, which shows its log once its game is over.
 *
 * Given to the `Tables` the application builds, it guards the endpoints that read the logs as well as
 * `DailyGames::finishedLog()`.
 */
final readonly class DailySeedDisclosure implements SeedDisclosure
{
    /** The game and the day an identifier of `DailyGames::tableId()` names. */
    private const string TABLE = '/^daily:([a-z][a-z0-9_-]*):([0-9]{4}-[0-9]{2}-[0-9]{2}):/';

    /** @var Closure(): DateTimeImmutable */
    private Closure $now;

    /**
     * @param DateTimeZone                  $zone the timezone the days are counted in, the same as the application's
     * @param ?Closure(): DateTimeImmutable $now  the current moment; Symfony's global clock, `Clock::get()`, when null
     */
    public function __construct(
        private DailySeed $seed,
        private DateTimeZone $zone,
        ?Closure $now = null,
    ) {
        $this->now = $now ?? static fn (): DateTimeImmutable => Clock::get()->now();
    }

    #[Override]
    public function mayShow(LogHeader $header): bool
    {
        if (1 !== preg_match(self::TABLE, $header->gameId, $parts) || $parts[1] !== $header->game) {
            return true;
        }

        try {
            $day = Day::fromString($parts[2]);
        } catch (InvalidMiniGame) {
            return true;
        }

        if (!hash_equals($this->seed->for($header->game, $day), $header->seed)) {
            return true;
        }

        return $day->isBefore(Day::of(($this->now)(), $this->zone));
    }
}

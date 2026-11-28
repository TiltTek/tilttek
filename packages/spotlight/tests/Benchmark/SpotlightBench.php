<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Tests\Benchmark;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\MockClock;
use Tilttek\Spotlight\Spotlight;
use Tilttek\Spotlight\Store\InMemoryTableStore;

/**
 * What a table asks of the spotlight: the view of a full table — 20 players, 19 hands raised — which a screen reads at
 * each change, and an evening of 1 000 scenes passed to the next player.
 */
final readonly class SpotlightBench
{
    private Spotlight $full;

    private MockClock $clock;

    public function __construct()
    {
        $this->clock = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $this->full = new Spotlight(new InMemoryTableStore(), $this->clock);
        $players = array_map(static fn (int $seat): string => 'player-'.$seat, range(1, 20));
        $this->full->open('full', $players);
        foreach ($players as $player) {
            $this->clock->sleep(7);
            $this->full->give('full', $player);
        }

        foreach (\array_slice($players, 0, 19) as $player) {
            $this->full->raiseHand('full', $player);
        }
    }

    public function benchViewOfAFullTable(): void
    {
        $this->full->view('full')->toArray();
    }

    public function benchOneThousandScenesPassedOn(): void
    {
        $clock = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $spotlight = new Spotlight(new InMemoryTableStore(), $clock);
        $spotlight->open('evening', array_map(static fn (int $seat): string => 'player-'.$seat, range(1, 6)));
        for ($scene = 0; $scene < 1_000; ++$scene) {
            $clock->sleep(13);
            $spotlight->giveNext('evening');
        }
    }
}

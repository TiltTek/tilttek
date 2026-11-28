<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Tests\Benchmark;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\MockClock;
use Tilttek\TablePresence\Presence;
use Tilttek\TablePresence\Role;
use Tilttek\TablePresence\Store\InMemoryPresenceStore;

/**
 * What a table asks of its presence: the view of a full table — 40 members with 5 tabs each — which each member's screen
 * reads at each change, the sweep of that table a scheduler runs every few seconds, and an evening of 1 000 heartbeats.
 */
final readonly class PresenceBench
{
    private Presence $full;

    private MockClock $clock;

    public function __construct()
    {
        $this->clock = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $this->full = new Presence(new InMemoryPresenceStore(), $this->clock);
        $members = ['gm' => Role::GameMaster];
        foreach (range(1, 39) as $seat) {
            $members['member-'.$seat] = Role::Player;
        }

        $this->full->open('full', $members);
        foreach (array_keys($members) as $member) {
            foreach (range(1, 5) as $tab) {
                $this->full->connect('full', $member, 'tab-'.$tab);
            }
        }
    }

    public function benchViewOfAFullTable(): void
    {
        $this->full->view('full', 'member-7')->toArray();
    }

    public function benchSweepOfAFullTable(): void
    {
        $this->full->sweep('full');
    }

    public function benchOneThousandHeartbeats(): void
    {
        $clock = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $presence = new Presence(new InMemoryPresenceStore(), $clock);
        $presence->open('evening', ['gm' => Role::GameMaster, 'ada' => Role::Player, 'bo' => Role::Player, 'cy' => Role::Player, 'di' => Role::Player]);

        $members = ['gm', 'ada', 'bo', 'cy', 'di'];
        for ($beat = 0; $beat < 1_000; ++$beat) {
            $clock->sleep(3);
            $presence->connect('evening', $members[$beat % 5], 'tab-1');
            if (0 === $beat % 10) {
                $presence->sweep('evening');
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use DateTimeInterface;
use Psr\Clock\ClockInterface;

/**
 * What a viewer reads of a timeline now, by a PSR-20 clock: the entries revealed to them, the next reveal to plan, and
 * what was revealed since a moment — what a scheduled task tells the players. It holds no state.
 */
final readonly class TimelineReader
{
    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * The entries the viewer reads now, in the order of the world.
     *
     * @return list<Entry>
     */
    public function seenBy(Timeline $timeline, Viewer $viewer): array
    {
        return $timeline->seenBy($viewer, $this->clock->now());
    }

    /**
     * The earliest reveal still to come, among the entries the viewer's audience admits, or among all entries when no
     * viewer is given; null when none is left.
     */
    public function nextReveal(Timeline $timeline, ?Viewer $viewer = null): ?RevealTime
    {
        $now = $this->clock->now();
        $next = null;

        foreach ($timeline->entriesAsAdded() as $entry) {
            $reveal = $entry->revealAt;

            if (null === $reveal || $reveal->isDueAt($now) || ($viewer instanceof Viewer && !$entry->audience->admits($viewer))) {
                continue;
            }

            if (null === $next || $reveal->isBefore($next)) {
                $next = $reveal;
            }
        }

        return $next;
    }

    /**
     * The entries revealed to the viewer after that moment and up to now, in the order of the world: those whose
     * reveal was not due then and is due now.
     *
     * @return list<Entry>
     */
    public function revealedSince(Timeline $timeline, Viewer $viewer, DateTimeInterface $since): array
    {
        $now = $this->clock->now();

        return array_values(array_filter(
            $timeline->entries(),
            static fn (Entry $entry): bool => $entry->revealAt instanceof RevealTime
                && $entry->revealAt->isDueAt($now)
                && !$entry->revealAt->isDueAt($since)
                && $entry->audience->admits($viewer),
        ));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Benchmark;

use DateTimeImmutable;
use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\Day;
use Tilttek\FantasyCalendar\LeapCycle;
use Tilttek\FantasyCalendar\LeapRule;
use Tilttek\FantasyCalendar\Month;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\Layout;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\TimelineCodec;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

/**
 * What the hot paths cost on the largest timeline, 10 000 entries of every precision and bound: the stored form read
 * back, the order of the world, what a player reads, the frieze of a century, and the status of one entry.
 */
final readonly class LarpTimelineBench
{
    private Calendar $calendar;

    private Timeline $timeline;

    /** @var array{version: int, calendar: string, entries: list<array<string, mixed>>} */
    private array $stored;

    private Day $from;

    private Day $to;

    public function __construct()
    {
        $this->calendar = new Calendar('reckoning', 'The Reckoning', [
            new Month('thaw', 'Thaw', 30),
            new Month('bloom', 'Bloom', 30),
            new Month('festival', 'Festival', 0, 1, false),
            new Month('harvest', 'Harvest', 30),
            new Month('frost', 'Frost', 30),
        ], ['One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven'], 0, new LeapRule([new LeapCycle(4)]));
        $entries = [];

        for ($i = 0; $i < Timeline::MAX_ENTRIES; ++$i) {
            $year = 1000 + $i % 1000;
            $start = match ($i % 5) {
                0 => WorldDate::day($year, 1 + $i % 2, 1 + $i % 30),
                1 => WorldDate::month($year, 4),
                2 => WorldDate::inYear($year),
                3 => WorldDate::decade($year)->flagged(true, false),
                default => WorldDate::century($year)->flagged(false, true),
            };
            $end = match ($i % 4) {
                0 => Bound::open(),
                1 => Bound::unknown(),
                default => Bound::known(WorldDate::inYear(min(1_000_000, $year + 100 + $i % 50))),
            };
            $entries[] = Entry::period('e'.$i, 'Entry '.$i, Bound::known($start), $end)
                ->withAudience(0 === $i % 3 ? Audience::keys('faction:north') : Audience::everyone())
                ->withRevealAt(0 === $i % 7 ? RevealTime::fromString('2027-07-14T18:00:00Z', 'America/Toronto') : null);
        }

        $this->timeline = Timeline::of($this->calendar, ...$entries);
        $this->stored = new TimelineCodec()->toArray($this->timeline);
        $this->from = $this->calendar->day(1500, 1, 1);
        $this->to = $this->calendar->day(1599, 5, 30);
    }

    public function benchReadBack(): void
    {
        new TimelineCodec()->fromArray($this->stored, $this->calendar);
    }

    public function benchOrderOfTheWorld(): void
    {
        $this->timeline->entries();
    }

    public function benchPlayerView(): void
    {
        $this->timeline->seenBy(Viewer::player('faction:north'), new DateTimeImmutable('2027-07-14 12:00:00 UTC'));
    }

    public function benchFriezeOfACentury(): void
    {
        Layout::of($this->timeline, $this->from, $this->to);
    }

    public function benchStatusOfAnEntry(): void
    {
        $this->timeline->statusOn('e4242', $this->from);
    }
}

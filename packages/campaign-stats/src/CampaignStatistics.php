<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use Tilttek\CampaignStats\Contract\CampaignSource;
use Tilttek\CampaignStats\Exception\PrivateLuck;

/**
 * The statistics of a campaign, computed from its source each time they are asked and never kept.
 */
final readonly class CampaignStatistics
{
    /** The most items read from each source for one result, so a request stays bounded however long the campaign. */
    public const int MAX_READ = 10_000;

    public function __construct(private CampaignSource $source, private int $maxRead = self::MAX_READ)
    {
        Guard::between($maxRead, 1, self::MAX_READ, 'The items read from a source');
    }

    public function summary(string $campaign, ?Period $period = null): CampaignSummary
    {
        Guard::identifier($campaign, 'A campaign');
        [$sessions, $sessionsTruncated] = $this->read($this->source->sessions($campaign, $period));
        [$milestones, $milestonesTruncated] = $this->read($this->source->milestones($campaign, $period));
        // Over a period the table's dice are withheld: two periods that overlap but for one roll would tell it apart.
        [$rolls, $rollsTruncated] = $period instanceof Period ? [[], false] : $this->read($this->source->rolls($campaign, null));

        $held = 0;
        $cancelled = 0;
        $minutes = 0;
        $withoutLength = 0;
        $first = null;
        $last = null;
        /** @var array<int|string, int> $attended a numeric identifier becomes an integer key */
        $attended = [];
        /** @var array<int|string, Session> $unique */
        $unique = [];

        // Two sources may report the same session, the scheduler and the play log: it counts once, as first yielded.
        foreach ($sessions as $session) {
            $unique[$session->id] ??= $session;
        }

        foreach ($unique as $session) {
            if (!$session->isHeld()) {
                ++$cancelled;

                continue;
            }

            ++$held;
            $first = null === $first || $session->on < $first ? $session->on : $first;
            $last = null === $last || $session->on > $last ? $session->on : $last;

            if (null === $session->minutes) {
                ++$withoutLength;
            } else {
                $minutes += $session->minutes;
            }

            foreach ($session->present as $player) {
                $attended[$player] = ($attended[$player] ?? 0) + 1;
            }
        }

        $attendance = [];

        foreach ($attended as $player => $count) {
            $attendance[] = new Attendance((string) $player, $count, $held);
        }

        // strcmp() rather than <=>, which compares numeric strings as numbers: one byte order for every identifier.
        usort($attendance, static fn (Attendance $a, Attendance $b): int => $a->attended === $b->attended ? strcmp($a->player, $b->player) : $b->attended <=> $a->attended);

        usort($milestones, static fn (Milestone $a, Milestone $b): int => $a->on <=> $b->on);

        return new CampaignSummary(
            $campaign,
            $period,
            $held,
            $cancelled,
            $minutes,
            $withoutLength,
            $first,
            $last,
            $attendance,
            $milestones,
            $period instanceof Period ? null : DiceSummary::ofTable($rolls),
            $sessionsTruncated || $milestonesTruncated || $rollsTruncated,
        );
    }

    /**
     * The dice of one player, shown to that player alone.
     *
     * @throws PrivateLuck when the viewer is someone else
     */
    public function luckOf(string $campaign, string $viewer, string $player, ?Period $period = null): DiceSummary
    {
        Guard::identifier($campaign, 'A campaign');

        if (Guard::identifier($viewer, 'A viewer') !== Guard::identifier($player, 'A player')) {
            throw PrivateLuck::of($player);
        }

        [$rolls] = $this->read($this->source->rolls($campaign, $period));

        return DiceSummary::of(array_filter($rolls, static fn (Roll $roll): bool => $roll->player === $player));
    }

    /**
     * @template T
     *
     * @param iterable<T> $items
     *
     * @return array{list<T>, bool} the first items, and whether more were left unread
     */
    private function read(iterable $items): array
    {
        $read = [];

        foreach ($items as $item) {
            if (\count($read) === $this->maxRead) {
                return [$read, true];
            }

            $read[] = $item;
        }

        return [$read, false];
    }
}

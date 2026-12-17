<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use DateTimeImmutable;

/**
 * The story of a campaign in numbers, over a period or its whole life, computed when asked.
 *
 * It holds no ranking of character deaths and no luck of one player: the dice are added up for the whole table, over
 * the campaign's whole life only, each kind of die shown when enough players share it; over a period they are null.
 */
final readonly class CampaignSummary
{
    /**
     * @param list<Attendance> $attendance the players who came, the most sessions first, then by identifier
     * @param list<Milestone>  $milestones in the order they were reached
     * @param bool             $truncated  whether a source held more than the statistics read, so the figures cover
     *                                     only part of the period
     */
    public function __construct(
        public string $campaign,
        public ?Period $period,
        public int $held,
        public int $cancelled,
        public int $minutes,
        public int $withoutLength,
        public ?DateTimeImmutable $firstSession,
        public ?DateTimeImmutable $lastSession,
        public array $attendance,
        public array $milestones,
        public ?DiceSummary $dice,
        public bool $truncated,
    ) {
    }

    /**
     * The average length of the sessions whose length is known, in whole minutes; null when none is.
     */
    public function averageMinutes(): ?int
    {
        $timed = $this->held - $this->withoutLength;

        return 0 === $timed ? null : intdiv($this->minutes, $timed);
    }

    public function attendanceOf(string $player): ?Attendance
    {
        foreach ($this->attendance as $attendance) {
            if ($attendance->player === $player) {
                return $attendance;
            }
        }

        return null;
    }

    /**
     * @return list<Milestone>
     */
    public function milestonesOf(MilestoneKind $kind): array
    {
        return array_values(array_filter($this->milestones, static fn (Milestone $milestone): bool => $milestone->kind === $kind));
    }
}

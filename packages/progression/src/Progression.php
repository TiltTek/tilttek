<?php

declare(strict_types=1);

namespace Tilttek\Progression;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Exception\UnknownStreak;
use Tilttek\Progression\Exception\UnknownTrack;
use Tilttek\Progression\Experience\Gain;
use Tilttek\Progression\Season\Season;
use Tilttek\Progression\Season\SeasonSchedule;
use Tilttek\Progression\Store\ExperienceStore;
use Tilttek\Progression\Store\MilestoneStore;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\Progression\Store\Total;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRule;
use Tilttek\Progression\Streak\StreakStatus;

/**
 * The members' progression: where a member — or a character — stands on each track, the seasons they finished, the
 * milestones they reached, their streaks, the days they freeze, the sweep that finds the streaks broken, and the
 * erasure of a member.
 *
 * Experience is never spent and never written by hand: it comes from the activity, through `ProgressionProjection`;
 * only a reset, at the member's request, takes it back.
 */
final readonly class Progression
{
    /**
     * Leaves room in a gain's activity, 255 bytes, for the reset's prefix and the season's code.
     */
    public const int MAX_RESET_KEY_LENGTH = 180;

    public function __construct(
        private Tracks $tracks,
        private StreakKeeper $streaks,
        private ExperienceStore $experience,
        private MilestoneStore $milestones,
        private StreakStore $streakStore,
        private ClockInterface $clock,
    ) {
    }

    public function tracks(): Tracks
    {
        return $this->tracks;
    }

    /**
     * Where the subject stands on the track now.
     *
     * @throws UnknownTrack
     */
    public function standing(ResourceReference $subject, string $track): Standing
    {
        $track = $this->tracks->get($track);
        $season = $track->seasons?->at($this->clock->now());
        $lifetime = $this->experience->lifetime($track->name, $subject);
        $experience = $track->seasons instanceof SeasonSchedule ? $season instanceof Season ? $this->experience->total($track->name, $subject, $season->code) : 0 : ($lifetime);

        return new Standing($track, $season, $track->curve->level($experience), $lifetime);
    }

    /**
     * Where the subject stands on every track, by name.
     *
     * @return list<Standing>
     */
    public function standings(ResourceReference $subject): array
    {
        return array_map(fn (Track $track): Standing => $this->standing($subject, $track->name), $this->tracks->all());
    }

    /**
     * What the subject reached in each past season of the track, the oldest first; the season under way and the
     * seasons the track no longer has are left out.
     *
     * @return list<SeasonResult>
     *
     * @throws UnknownTrack
     */
    public function history(ResourceReference $subject, string $track): array
    {
        $track = $this->tracks->get($track);
        $now = $this->clock->now();
        $results = [];

        foreach ($this->experience->seasons($track->name, $subject) as $total) {
            $season = $track->seasons?->named($total->season);

            if ($season instanceof Season && $season->end <= $now) {
                $results[] = new SeasonResult($season, $track->curve->level($total->experience));
            }
        }

        usort($results, static fn (SeasonResult $a, SeasonResult $b): int => $a->season->start <=> $b->season->start);

        return $results;
    }

    /**
     * The milestones the subject reached, in the order they were reached.
     *
     * @return list<ReachedMilestone>
     */
    public function milestones(ResourceReference $subject): array
    {
        return $this->milestones->of($subject);
    }

    /**
     * Where the member stands with the streak now.
     *
     * @throws UnknownStreak
     */
    public function streak(ResourceReference $member, string $streak): StreakStatus
    {
        return $this->streaks->status($this->streaks->rules()->get($streak), $member, $this->clock->now());
    }

    /**
     * Where the member stands with every streak, by name.
     *
     * @return list<StreakStatus>
     */
    public function streaks(ResourceReference $member): array
    {
        return array_map(fn (StreakRule $rule): StreakStatus => $this->streak($member, $rule->name), $this->streaks->rules()->all());
    }

    /**
     * Brings the subject back to zero on the track — a new character, a personal season —, the history kept: each
     * season's experience, and the experience outside any season, is taken back by a gain of the rule `#reset`, at
     * the request of the member, the subject itself when null. The milestones reached stay. A key resets once; returns
     * how much experience was taken back.
     *
     * The experience is taken back as it stands: a rebuild under other rules keeps the reset as it was written.
     *
     * @throws UnknownTrack
     * @throws InvalidProgression when the key is not 1 to 180 bytes
     */
    public function reset(ResourceReference $subject, string $track, string $key, ?ResourceReference $member = null): int
    {
        $track = $this->tracks->get($track);

        if ('' === $key || \strlen($key) > self::MAX_RESET_KEY_LENGTH) {
            throw InvalidProgression::because(\sprintf('A reset key is 1 to %d bytes.', self::MAX_RESET_KEY_LENGTH));
        }

        $totals = [new Total($track->name, $subject, '', $this->experience->total($track->name, $subject, '')), ...$this->experience->seasons($track->name, $subject)];
        $now = $this->clock->now();
        $taken = 0;

        foreach ($totals as $total) {
            $gain = new Gain($track->name, Gain::RESET_RULE, $subject, $member ?? $subject, '#reset:'.$key.('' === $total->season ? '' : '@'.$total->season), -$total->experience, $now, $total->season);

            if (0 !== $total->experience && $this->experience->add($gain)) {
                // Nothing to tell: the member asked for it.
                $this->experience->markDelivered($gain);
                $taken += $total->experience;
            }
        }

        return $taken;
    }

    /**
     * Freezes the member's day — or week — holding the moment: a missed unit frozen keeps the streak alive without
     * adding to it. The application decides who may freeze and what it costs — a reward bought with points, a few a
     * month —; false when the unit was frozen already.
     *
     * @throws UnknownStreak
     */
    public function freeze(ResourceReference $member, string $streak, DateTimeImmutable $moment): bool
    {
        return $this->streaks->freeze($this->streaks->rules()->get($streak), $member, $moment);
    }

    /**
     * Thaws a unit frozen by mistake or whose price was refunded; false when it was not frozen.
     *
     * @throws UnknownStreak
     */
    public function thaw(ResourceReference $member, string $streak, DateTimeImmutable $moment): bool
    {
        return $this->streaks->thaw($this->streaks->rules()->get($streak), $member, $moment);
    }

    /**
     * Finds the streaks broken since the members' last gestures — to run once a day, or once an hour for members
     * across timezones — and tells the observer of each.
     *
     * @return int how many broke
     */
    public function sweep(): int
    {
        return $this->streaks->sweep($this->clock->now());
    }

    /**
     * Erases the member: the experience they and their gestures earned, their milestones, their streaks.
     */
    public function erase(ResourceReference $member): Erasure
    {
        return new Erasure(
            $this->experience->eraseMember($member),
            $this->milestones->eraseMember($member),
            $this->streakStore->eraseMember($member),
        );
    }

    /**
     * The experience gains of the subject.
     *
     * @return list<Gain>
     */
    public function gains(ResourceReference $subject): array
    {
        return $this->experience->of($subject);
    }

    /**
     * The member's experience gains and those their gestures brought to another subject — a character —, for the
     * member's export: what `erase()` removes.
     *
     * @return list<Gain>
     */
    public function gainsOfMember(ResourceReference $member): array
    {
        return $this->experience->ofMember($member);
    }

    /**
     * The member's milestones and those their gestures reached for another subject — a character —, for the member's
     * export: what `erase()` removes.
     *
     * @return list<ReachedMilestone>
     */
    public function milestonesOfMember(ResourceReference $member): array
    {
        return $this->milestones->ofMember($member);
    }
}

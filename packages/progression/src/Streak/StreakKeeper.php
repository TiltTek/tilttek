<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Exception\StreakRefused;
use Tilttek\Progression\Exception\UnknownStreak;
use Tilttek\Progression\ProgressionObserver;
use Tilttek\Progression\Store\StreakStore;

/**
 * Keeps the members' streaks: the gestures that make a unit active, the state that tells when a streak breaks, the
 * units kept without a gesture — frozen, paused, excused by the site —, the streaks two members share, the sweep that
 * finds the streaks broken since the members' last gestures, and the reminders of a streak in danger.
 *
 * A streak breaks once: the member is told when a gesture or the sweep finds the run they were on over; the two
 * members of a shared streak are told together, by the same means.
 */
final readonly class StreakKeeper
{
    public function __construct(
        private StreakRules $rules,
        private StreakStore $store,
        private ?ProgressionObserver $observer = null,
    ) {
    }

    public function rules(): StreakRules
    {
        return $this->rules;
    }

    /**
     * Makes the unit of the gesture active — its own, or with a catch-up run out the one it is recorded in —, then
     * brings the member's state, and the shared streaks of theirs it moves, up to `now`, the moment it is recorded.
     *
     * @param bool $announce whether a run found broken, or a run begun, is told to the observer
     * @param int  $dayStart the minutes after midnight the member's day starts at
     */
    public function record(StreakRule $rule, ResourceReference $member, string $activity, DateTimeImmutable $occurredAt, DateTimeZone $timezone, DateTimeImmutable $now, bool $announce, int $dayStart = 0): void
    {
        $this->store->add(new StreakGesture($rule->name, $member, $activity, $rule->unitOf($occurredAt, $now, $timezone, $dayStart), $occurredAt));
        $this->refresh($rule, $member, $now, [$timezone, $dayStart], $announce);
        $this->refreshSharedOf($rule, $member, $now, $announce);
    }

    /**
     * Removes the gestures of a cancelled activity and brings the states they touched, and the shared streaks, up to
     * `now`, silently.
     */
    public function cancel(string $activity, DateTimeImmutable $now): void
    {
        foreach ($this->store->remove($activity) as $gesture) {
            try {
                $rule = $this->rules->get($gesture->streak);
                $this->refresh($rule, $gesture->member, $now, null, false);
                $this->refreshSharedOf($rule, $gesture->member, $now, false);
            } catch (UnknownStreak) {
                // A streak the configuration no longer has: its gesture is gone, nothing is left to count.
            }
        }
    }

    /**
     * Where the member stands with the streak at `now`, in the timezone of their last gesture and from the time their
     * day started at.
     */
    public function status(StreakRule $rule, ResourceReference $member, DateTimeImmutable $now): StreakStatus
    {
        $day = $this->dayOf($this->store->state($rule->name, $member));

        return StreakCalculator::status($rule->name, $this->store->units($rule->name, $member), $this->kept($rule, $member, ...$day), $rule->grace, $rule->unit->index($now, ...$day), $rule->schedule);
    }

    /**
     * Freezes the member's day — or week — holding the moment, read as their last gesture was; false when it was
     * frozen already.
     */
    public function freeze(StreakRule $rule, ResourceReference $member, DateTimeImmutable $moment): bool
    {
        return $this->store->freeze($rule->name, $member, $this->unitOf($rule, $member, $moment));
    }

    public function thaw(StreakRule $rule, ResourceReference $member, DateTimeImmutable $moment): bool
    {
        return $this->store->thaw($rule->name, $member, $this->unitOf($rule, $member, $moment));
    }

    /**
     * Pauses the member's streak from `from` until `until`, excluded: each unit it touches keeps the run without adding
     * to it. A pause starts no earlier than the unit holding `now`, and stays within the streak's allowance of units
     * a year, counted by the calendar year — the ISO year of a week — the unit falls in.
     *
     * @return int how many units were paused that were not already
     *
     * @throws StreakRefused
     */
    public function pause(StreakRule $rule, ResourceReference $member, DateTimeImmutable $from, DateTimeImmutable $until, DateTimeImmutable $now): int
    {
        if (0 === $rule->pausePerYear) {
            throw StreakRefused::because(\sprintf('The streak "%s" cannot be paused.', $rule->name));
        }

        if ($until <= $from || $this->unitOf($rule, $member, $from) < $this->unitOf($rule, $member, $now)) {
            throw StreakRefused::because('A pause ends after it starts, and starts no earlier than today.');
        }

        $units = range($this->unitOf($rule, $member, $from), $this->unitOf($rule, $member, $until->sub(new DateInterval('PT1S'))));
        $byYear = [];

        foreach (array_unique([...$this->store->paused($rule->name, $member), ...$units]) as $unit) {
            $year = substr($rule->unit->label($unit), 0, 4);
            $byYear[$year] = ($byYear[$year] ?? 0) + 1;

            if ($byYear[$year] > $rule->pausePerYear) {
                throw StreakRefused::because(\sprintf('The streak "%s" is paused at most %d units in %s.', $rule->name, $rule->pausePerYear, $year));
            }
        }

        return \count(array_filter($units, fn (int $unit): bool => $this->store->pause($rule->name, $member, $unit)));
    }

    /**
     * Ends the member's pause: the paused units from the one holding `now` on are no longer paused.
     *
     * @return int how many units were unpaused
     */
    public function resume(StreakRule $rule, ResourceReference $member, DateTimeImmutable $now): int
    {
        $current = $this->unitOf($rule, $member, $now);

        return \count(array_filter($this->store->paused($rule->name, $member), fn (int $unit): bool => $unit >= $current && $this->store->unpause($rule->name, $member, $unit)));
    }

    /**
     * Where a shared streak stands at `now`: it counts from the unit it was accepted in, a unit is active when both
     * members made the gesture and kept when each made it or had it kept; the unit not over for one of them is not
     * over. Nothing tells which member missed a unit.
     *
     * @throws UnknownStreak
     */
    public function shared(SharedStreak $shared, DateTimeImmutable $now): SharedStreakStatus
    {
        $rule = $this->rules->get($shared->streak);

        if (!$shared->acceptedAt instanceof DateTimeImmutable) {
            return new SharedStreakStatus($shared, new StreakStatus($rule->name, graceLeft: $rule->grace->allowed ?? 0));
        }

        $since = \PHP_INT_MIN;
        $current = \PHP_INT_MAX;
        $covered = [];

        foreach ([$shared->inviter, $shared->invitee] as $member) {
            $day = $this->dayOf($this->store->state($rule->name, $member));
            $since = max($since, $rule->unit->index($shared->acceptedAt, ...$day));
            $current = min($current, $rule->unit->index($now, ...$day));
            $covered[] = [array_flip($this->store->units($rule->name, $member)), array_flip($this->kept($rule, $member, ...$day))];
        }

        $active = [];
        $kept = [];

        // A unit counts only when both members covered it: the first member's units are enough to look at.
        foreach (array_keys($covered[0][0] + $covered[0][1]) as $unit) {
            // 2 when the member made the gesture, 1 when the unit was kept for them, 0 when they missed it.
            $both = array_map(static fn (array $sets): int => isset($sets[0][$unit]) ? 2 : (int) isset($sets[1][$unit]), $covered);

            if ($unit < $since || 0 === min($both)) {
                continue;
            }

            if ([2, 2] === $both) {
                $active[] = $unit;
            } else {
                $kept[] = $unit;
            }
        }

        // $active is sorted: it follows the first member's units, which the store sorts.
        return new SharedStreakStatus($shared, StreakCalculator::status($rule->name, $active, $kept, $rule->grace, $current, $rule->schedule));
    }

    /**
     * Forgets the gestures from `since` on — all of them when `since` is null —, before a rebuild replays them; the
     * states stay, brought up to date by the replay and the sweep.
     */
    public function forgetSince(?DateTimeImmutable $since): void
    {
        $this->store->forget($since);
    }

    /**
     * Finds the streaks broken since the members' last gestures, shared ones included, and tells the observer of each.
     *
     * @return int how many broke
     */
    public function sweep(DateTimeImmutable $now): int
    {
        $broken = 0;

        foreach ($this->rules->all() as $rule) {
            // A timezone and a day start move the current unit by one at most: the states active before it may have broken.
            foreach ($this->store->alive($rule->name, $rule->unit->index($now, new DateTimeZone('UTC'))) as $state) {
                if ($this->refresh($rule, $state->member, $now, null, true)) {
                    ++$broken;
                }
            }

            foreach ($this->store->aliveShared($rule->name) as $shared) {
                if ($this->refreshShared($shared, $now, true)) {
                    ++$broken;
                }
            }
        }

        return $broken;
    }

    /**
     * Tells the members who asked for it that their streak is in danger: once a unit, from the time they chose in their
     * own day, when the run they are on is alive, the unit asks for a gesture and none was made nor is it kept. A
     * weekly streak is told on the last day of its week only. To run once an hour.
     *
     * @return int how many members were told
     */
    public function remind(DateTimeImmutable $now): int
    {
        $told = 0;

        foreach ($this->rules->all() as $rule) {
            foreach ($this->store->reminders($rule->name) as $reminder) {
                [$timezone, $dayStart] = $this->dayOf($this->store->state($rule->name, $reminder->member));
                $unit = $rule->unit->index($now, $timezone, $dayStart);

                if ($reminder->lastUnit === $unit || !$this->due($rule, $reminder->minutes, $now, $timezone, $dayStart)) {
                    continue;
                }

                $units = $this->store->units($rule->name, $reminder->member);
                $kept = $this->kept($rule, $reminder->member, $timezone, $dayStart);
                $status = StreakCalculator::status($rule->name, $units, $kept, $rule->grace, $unit, $rule->schedule);

                if (!$status->isAlive() || \in_array($unit, $units, true) || \in_array($unit, $kept, true)) {
                    continue;
                }

                $current = $this->store->reminder($rule->name, $reminder->member);

                // The round takes time: a member may have stopped or changed their reminder, or been erased, since.
                if (!$current instanceof Reminder || $current->minutes !== $reminder->minutes || $current->lastUnit !== $reminder->lastUnit) {
                    continue;
                }

                // Told before it is noted: an observer that fails is told again by the next round.
                $this->observer?->streakInDanger(new StreakInDanger($rule->name, $reminder->member, $status->current, $unit, $status->graceLeft, $now));
                $this->store->markReminded($reminder, $unit);
                ++$told;
            }
        }

        return $told;
    }

    /**
     * Whether a reminder at `minutes` is due at `now`: the unit asks for a gesture, it ends with the member's day, and
     * the time they chose has come in it.
     */
    private function due(StreakRule $rule, int $minutes, DateTimeImmutable $now, DateTimeZone $timezone, int $dayStart): bool
    {
        $unit = $rule->unit->index($now, $timezone, $dayStart);

        if (!$rule->asks($unit) || $rule->unit->index($now->modify('+1 day'), $timezone, $dayStart) === $unit) {
            return false;
        }

        $local = $now->setTimezone($timezone);
        // Both measured from the start of the member's day, so that 01:00 comes after 20:00 in a day that starts at 04:00.
        $elapsed = ((int) $local->format('G') * 60 + (int) $local->format('i') - $dayStart + StreakUnit::MINUTES_A_DAY) % StreakUnit::MINUTES_A_DAY;

        return $elapsed >= ($minutes - $dayStart + StreakUnit::MINUTES_A_DAY) % StreakUnit::MINUTES_A_DAY;
    }

    /**
     * Brings the member's state up to `now`: a run that was alive and is over is told to the observer when
     * `announce` says so, before the state is saved, so that a failed observer is told again by the next refresh; so
     * is a run begun — the member's first, or one after a run that broke — when they have no reminder yet.
     *
     * @param array{DateTimeZone, int}|null $day the timezone and day start of the gesture; the last one's when null
     *
     * @return bool whether a run broke
     */
    private function refresh(StreakRule $rule, ResourceReference $member, DateTimeImmutable $now, ?array $day, bool $announce): bool
    {
        $state = $this->store->state($rule->name, $member);
        [$timezone, $dayStart] = $day ?? $this->dayOf($state);
        $units = $this->store->units($rule->name, $member);

        if ([] === $units) {
            $this->store->discard($rule->name, $member);

            return false;
        }

        $status = StreakCalculator::status($rule->name, $units, $this->kept($rule, $member, $timezone, $dayStart), $rule->grace, $rule->unit->index($now, $timezone, $dayStart), $rule->schedule);
        $broke = $state instanceof StreakState && $state->isAlive() && (null === $status->start || $status->start > $state->lastActive);

        // The observer is told before the state is saved: when it fails, the run kept alive is found broken again.
        if ($broke && $announce) {
            $this->observer?->streakBroken(new StreakBroken($rule->name, $member, $state->current, $state->lastActive, $now));
        }

        $begun = null !== $status->start && (!$state instanceof StreakState || !$state->isAlive() || $broke);

        // The moment to offer the reminder, which stays off until the member turns it on.
        if ($begun && $announce && !$this->store->reminder($rule->name, $member) instanceof Reminder) {
            $this->observer?->streakStarted(new StreakStarted($rule->name, $member, $status->start, $now, $state instanceof StreakState));
        }

        $this->store->save(new StreakState($rule->name, $member, $status->current, $status->best, $status->start, $units[\count($units) - 1], $timezone->getName(), $dayStart));

        return $broke;
    }

    /**
     * Brings the accepted shared streaks of the member and the streak up to `now`.
     */
    private function refreshSharedOf(StreakRule $rule, ResourceReference $member, DateTimeImmutable $now, bool $announce): void
    {
        foreach ($this->store->sharedWith($member) as $shared) {
            if ($shared->streak === $rule->name && $shared->isAccepted()) {
                $this->refreshShared($shared, $now, $announce);
            }
        }
    }

    /**
     * Brings the shared streak up to `now`, as `refresh()` does a member's state: a run that was alive and is over is
     * told before the run seen is noted.
     *
     * @return bool whether its run broke
     */
    private function refreshShared(SharedStreak $shared, DateTimeImmutable $now, bool $announce): bool
    {
        $status = $this->shared($shared, $now)->status;
        $broke = $shared->isAlive() && (null === $status->start || $status->start > $shared->lastActive);

        if ($broke && $announce) {
            $this->observer?->sharedStreakBroken(new SharedStreakBroken($shared, $shared->current, (int) $shared->lastActive, $now));
        }

        $this->store->seeShared($shared->key, $status->current, $status->lastActive);

        return $broke;
    }

    /**
     * The units kept for the member without a gesture: frozen, paused, or excused by the site in their day.
     *
     * @return list<int> in no order, a unit perhaps twice: the calculator reads them as a set
     */
    private function kept(StreakRule $rule, ResourceReference $member, DateTimeZone $timezone, int $dayStart): array
    {
        $kept = [...$this->store->frozen($rule->name, $member), ...$this->store->paused($rule->name, $member)];

        foreach ($this->store->excuses() as $excuse) {
            if ($excuse->excuses($rule->name) && $excuse->covers($member)) {
                $kept = [...$kept, ...$excuse->units($rule->unit, $timezone, $dayStart)];
            }
        }

        return $kept;
    }

    private function unitOf(StreakRule $rule, ResourceReference $member, DateTimeImmutable $moment): int
    {
        return $rule->unit->index($moment, ...$this->dayOf($this->store->state($rule->name, $member)));
    }

    /**
     * The timezone and day start of the member's last gesture; the rules' timezone and midnight before any.
     *
     * @return array{DateTimeZone, int}
     */
    private function dayOf(?StreakState $state): array
    {
        return $state instanceof StreakState ? [new DateTimeZone($state->timezone), $state->dayStart] : [$this->rules->timezone, 0];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Progression;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Progression\Contract\SharedStreakLock;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Exception\StreakRefused;
use Tilttek\Progression\Exception\UnknownStreak;
use Tilttek\Progression\Exception\UnknownTrack;
use Tilttek\Progression\Experience\Gain;
use Tilttek\Progression\Lock\InMemorySharedStreakLock;
use Tilttek\Progression\Season\Season;
use Tilttek\Progression\Season\SeasonSchedule;
use Tilttek\Progression\Store\ExperienceStore;
use Tilttek\Progression\Store\MilestoneStore;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\Progression\Store\Total;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\SharedStreakStatus;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRule;
use Tilttek\Progression\Streak\StreakStatus;
use Tilttek\Progression\Streak\StreakUnit;

/**
 * The members' progression: where a member — or a character — stands on each track, the seasons they finished, the
 * milestones they reached, their streaks, the days they freeze or pause, the stretches the site excuses, the streaks
 * two members share, the sweep that finds the streaks broken, the reminders of a streak in danger, and the erasure of
 * a member.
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

    /**
     * The shared streaks a member may be part of, invitations included, unless the application says otherwise: with
     * more, a member keeps up with none.
     */
    public const int SHARED_LIMIT = 5;

    /**
     * @param int              $sharedLimit the shared streaks a member may be part of, invitations included
     * @param SharedStreakLock $sharedLock  keeps two invitations of a member apart, so that the limit holds; the
     *                                      default holds within one process
     */
    public function __construct(
        private Tracks $tracks,
        private StreakKeeper $streaks,
        private ExperienceStore $experience,
        private MilestoneStore $milestones,
        private StreakStore $streakStore,
        private ClockInterface $clock,
        private int $sharedLimit = self::SHARED_LIMIT,
        private SharedStreakLock $sharedLock = new InMemorySharedStreakLock(),
    ) {
        if ($sharedLimit < 0) {
            throw InvalidProgression::because(\sprintf('A member shares 0 streaks or more; %d is not.', $sharedLimit));
        }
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
     * Pauses the member's streak — vacation, illness — from `from` until `until`, excluded: the days or weeks it touches
     * keep the run without adding to it, at no cost, within the streak's allowance a year. A pause starts no earlier
     * than today; returns how many units it paused that were not already.
     *
     * @throws UnknownStreak
     * @throws StreakRefused when the streak is not paused, the pause starts before today or goes past the allowance
     */
    public function pause(ResourceReference $member, string $streak, DateTimeImmutable $from, DateTimeImmutable $until): int
    {
        return $this->streaks->pause($this->streaks->rules()->get($streak), $member, $from, $until, $this->clock->now());
    }

    /**
     * The days — or weeks — the member paused, by streak, those of no streak left out: `['daily' => ['2026-12-24',
     * '2026-12-25']]`.
     *
     * @return array<string, list<string>>
     */
    public function pauses(ResourceReference $member): array
    {
        $pauses = [];

        foreach ($this->streaks->rules()->all() as $rule) {
            $paused = $this->streakStore->paused($rule->name, $member);

            if ([] !== $paused) {
                $pauses[$rule->name] = array_map($rule->unit->label(...), $paused);
            }
        }

        return $pauses;
    }

    /**
     * Ends the member's pause from today on; returns how many units it unpaused.
     *
     * @throws UnknownStreak
     */
    public function resume(ResourceReference $member, string $streak): int
    {
        return $this->streaks->resume($this->streaks->rules()->get($streak), $member, $this->clock->now());
    }

    /**
     * Excuses a stretch of time — an outage, a closure —: the streaks it names do not break over it, for the members
     * it names or for every member, and do not grow; false when an excuse with its key is kept already.
     */
    public function excuse(Excuse $excuse): bool
    {
        return $this->streakStore->excuse($excuse);
    }

    /**
     * Lifts an excuse given by mistake; false when there is none with the key.
     */
    public function lift(string $key): bool
    {
        return $this->streakStore->lift($key);
    }

    /**
     * @return list<Excuse>
     */
    public function excuses(): array
    {
        return $this->streakStore->excuses();
    }

    /**
     * The excuses that name the member, for their export: those of every member are the site's.
     *
     * @return list<Excuse>
     */
    public function excusesOf(ResourceReference $member): array
    {
        return array_values(array_filter($this->streakStore->excuses(), static fn (Excuse $excuse): bool => $excuse->names($member)));
    }

    /**
     * Invites a member to keep a streak with another: it counts nothing until the invitee accepts. Neither may be
     * part of more shared streaks than the limit, and two members share a streak once: both are checked and the
     * invitation written under the lock of both members.
     *
     * @throws UnknownStreak
     * @throws InvalidProgression when the key is not 1 to 255 bytes, or both members are the same
     * @throws StreakRefused      when a limit is reached, the pair already shares the streak, or the key is taken
     */
    public function invite(string $key, string $streak, ResourceReference $inviter, ResourceReference $invitee): SharedStreak
    {
        $shared = new SharedStreak($key, $this->streaks->rules()->get($streak)->name, $inviter, $invitee, $this->clock->now());

        return $this->sharedLock->hold([$inviter, $invitee], fn (): SharedStreak => $this->share($shared));
    }

    /**
     * @throws StreakRefused
     */
    private function share(SharedStreak $shared): SharedStreak
    {
        [$streak, $inviter, $invitee] = [$shared->streak, $shared->inviter, $shared->invitee];

        foreach ([$inviter, $invitee] as $member) {
            $current = $this->streakStore->sharedWith($member);

            if (\count($current) >= $this->sharedLimit) {
                throw StreakRefused::because(\sprintf('A member shares at most %d streaks.', $this->sharedLimit));
            }

            if (array_any($current, static fn (SharedStreak $other): bool => $other->streak === $streak && $other->involves($inviter) && $other->involves($invitee))) {
                throw StreakRefused::because(\sprintf('The two members already share the streak "%s".', $streak));
            }
        }

        if (!$this->streakStore->share($shared)) {
            throw StreakRefused::because(\sprintf('A shared streak is already kept under "%s".', $shared->key));
        }

        return $shared;
    }

    /**
     * The invitee accepts the shared streak: it counts from today.
     *
     * @throws StreakRefused when there is no such invitation for the member, or it was accepted already
     */
    public function accept(string $key, ResourceReference $member): SharedStreak
    {
        $shared = $this->streakStore->shared($key);
        $now = $this->clock->now();

        if (!$shared instanceof SharedStreak || !$shared->invitee->equals($member) || !$this->streakStore->acceptShared($key, $now)) {
            throw StreakRefused::because(\sprintf('The member has no invitation "%s" to accept.', $key));
        }

        return $shared->accepted($now);
    }

    /**
     * Either member ends the shared streak — or declines the invitation, or takes it back —; false when the member is
     * not part of one under the key.
     */
    public function leave(string $key, ResourceReference $member): bool
    {
        $shared = $this->streakStore->shared($key);

        return $shared instanceof SharedStreak && $shared->involves($member) && $this->streakStore->unshare($key);
    }

    /**
     * Where the shared streak stands now; null when there is none with the key. It shows the run the members are on
     * together, never which of them missed a day.
     *
     * @throws UnknownStreak when the configuration no longer has its streak
     */
    public function sharedStreak(string $key): ?SharedStreakStatus
    {
        $shared = $this->streakStore->shared($key);

        return $shared instanceof SharedStreak ? $this->streaks->shared($shared, $this->clock->now()) : null;
    }

    /**
     * Where the shared streaks the member is part of stand now, invitations included, by key; those of a streak the
     * configuration no longer has are left out.
     *
     * @return list<SharedStreakStatus>
     */
    public function sharedStreaks(ResourceReference $member): array
    {
        $now = $this->clock->now();
        $statuses = [];

        foreach ($this->streakStore->sharedWith($member) as $shared) {
            try {
                $statuses[] = $this->streaks->shared($shared, $now);
            } catch (UnknownStreak) {
                // A streak removed from the configuration: nothing left to count.
            }
        }

        return $statuses;
    }

    /**
     * Turns on the reminder of the streak in danger, at the time written `HH:MM` in the member's own day: the
     * application offers it when the observer is told a first run began, and calls this when the member accepts.
     *
     * @throws UnknownStreak
     * @throws InvalidProgression when the time is not one
     */
    public function remindAt(ResourceReference $member, string $streak, string $time): void
    {
        $rule = $this->streaks->rules()->get($streak);
        $minutes = StreakUnit::minutes($time) ?? throw InvalidProgression::because(\sprintf('A reminder is at a time written HH:MM; "%s" is not one.', $time));

        $this->streakStore->remind(new Reminder($rule->name, $member, $minutes, $this->streakStore->reminder($rule->name, $member)?->lastUnit));
    }

    /**
     * Turns the reminder off; false when it was off.
     *
     * @throws UnknownStreak
     */
    public function stopReminding(ResourceReference $member, string $streak): bool
    {
        return $this->streakStore->stopReminding($this->streaks->rules()->get($streak)->name, $member);
    }

    /**
     * The time of the member's reminder for the streak, `HH:MM`; null when it is off.
     *
     * @throws UnknownStreak
     */
    public function reminder(ResourceReference $member, string $streak): ?string
    {
        $reminder = $this->streakStore->reminder($this->streaks->rules()->get($streak)->name, $member);

        return $reminder instanceof Reminder ? \sprintf('%02d:%02d', intdiv($reminder->minutes, 60), $reminder->minutes % 60) : null;
    }

    /**
     * Tells the members whose streak is in danger at the time they chose, once a day — to run once an hour.
     *
     * @return int how many were told
     */
    public function remind(): int
    {
        return $this->streaks->remind($this->clock->now());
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
     * Erases the member: the experience they and their gestures earned, their milestones, their streaks with their
     * pauses and reminders, and the streaks they share; the excuses that name them no longer do.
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

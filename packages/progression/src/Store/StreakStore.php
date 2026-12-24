<?php

declare(strict_types=1);

namespace Tilttek\Progression\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakState;

/**
 * Where the streaks are kept: the gestures that made a unit active, one per streak and activity; the units a member
 * froze or paused; the state of each member's streak, to tell when it breaks; the stretches the site excused; the
 * streaks members share, with the run each was last seen on; and the reminders they asked for.
 */
interface StreakStore
{
    /**
     * Keeps the gesture; false when the activity already made a unit of this streak active.
     */
    public function add(StreakGesture $gesture): bool;

    /**
     * Removes every gesture of the activity, for its cancellation, and returns them.
     *
     * @return list<StreakGesture>
     */
    public function remove(string $activity): array;

    /**
     * The member's active units, sorted, each once.
     *
     * @return list<int>
     */
    public function units(string $streak, ResourceReference $member): array;

    /**
     * Freezes a unit: false when it was frozen already.
     */
    public function freeze(string $streak, ResourceReference $member, int $unit): bool;

    /**
     * Thaws a unit: false when it was not frozen.
     */
    public function thaw(string $streak, ResourceReference $member, int $unit): bool;

    /**
     * The member's frozen units, sorted.
     *
     * @return list<int>
     */
    public function frozen(string $streak, ResourceReference $member): array;

    /**
     * Pauses a unit: false when it was paused already.
     */
    public function pause(string $streak, ResourceReference $member, int $unit): bool;

    /**
     * Lifts the pause of a unit: false when it was not paused.
     */
    public function unpause(string $streak, ResourceReference $member, int $unit): bool;

    /**
     * The member's paused units, sorted.
     *
     * @return list<int>
     */
    public function paused(string $streak, ResourceReference $member): array;

    /**
     * Keeps the excuse: false when one with its key is kept already.
     */
    public function excuse(Excuse $excuse): bool;

    /**
     * Removes the excuse with the key: false when there is none.
     */
    public function lift(string $key): bool;

    /**
     * The excuses, sorted by their start, then by key.
     *
     * @return list<Excuse>
     */
    public function excuses(): array;

    /**
     * Keeps the shared streak: false when one with its key is kept already.
     */
    public function share(SharedStreak $shared): bool;

    /**
     * Notes the shared streak accepted at the moment: false when there is none with the key, or it was accepted
     * already.
     */
    public function acceptShared(string $key, DateTimeImmutable $at): bool;

    /**
     * Removes the shared streak: false when there is none with the key.
     */
    public function unshare(string $key): bool;

    public function shared(string $key): ?SharedStreak;

    /**
     * Notes the run the shared streak was seen on, and the last unit both members were active; nothing when there is
     * none with the key.
     */
    public function seeShared(string $key, int $current, ?int $lastActive): void;

    /**
     * The shared streaks of the streak whose run was alive when last seen, sorted by key: those that may have broken.
     *
     * @return list<SharedStreak>
     */
    public function aliveShared(string $streak): array;

    /**
     * The shared streaks the member is part of, accepted or not, sorted by key.
     *
     * @return list<SharedStreak>
     */
    public function sharedWith(ResourceReference $member): array;

    /**
     * Keeps the reminder, in place of the member's earlier one for the streak.
     */
    public function remind(Reminder $reminder): void;

    /**
     * Notes that the member was told for the unit, if their reminder for the streak is still at the minutes of the one
     * read: one stopped, changed or erased since stays as it is, and none is written back.
     */
    public function markReminded(Reminder $read, int $unit): void;

    /**
     * Removes the member's reminder for the streak: false when there is none.
     */
    public function stopReminding(string $streak, ResourceReference $member): bool;

    public function reminder(string $streak, ResourceReference $member): ?Reminder;

    /**
     * The reminders of the streak, sorted by member.
     *
     * @return list<Reminder>
     */
    public function reminders(string $streak): array;

    public function state(string $streak, ResourceReference $member): ?StreakState;

    public function save(StreakState $state): void;

    public function discard(string $streak, ResourceReference $member): void;

    /**
     * The states of the streak still alive whose last active unit is before `before`: those that may have broken.
     *
     * @return list<StreakState>
     */
    public function alive(string $streak, int $before): array;

    /**
     * Forgets the gestures of the activities from `since` on — all of them when `since` is null —, before a rebuild.
     *
     * @return int how many were forgotten
     */
    public function forget(?DateTimeImmutable $since): int;

    /**
     * Removes the member's gestures, frozen and paused units, states, reminders, and the streaks they share, and takes
     * them out of the excuses that name them — removing an excuse that named only them.
     *
     * @return int how many were removed
     */
    public function eraseMember(ResourceReference $member): int;
}

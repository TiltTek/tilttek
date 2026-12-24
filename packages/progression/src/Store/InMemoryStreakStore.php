<?php

declare(strict_types=1);

namespace Tilttek\Progression\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakState;

/**
 * The streaks in memory, forgotten with the process: for tests, scripts and examples.
 */
final class InMemoryStreakStore implements StreakStore
{
    /**
     * @var array<string, StreakGesture>
     */
    private array $gestures = [];

    /**
     * @var array<string, array{string, ResourceReference, int}>
     */
    private array $frozen = [];

    /**
     * @var array<string, array{string, ResourceReference, int}>
     */
    private array $paused = [];

    /**
     * @var array<string, StreakState>
     */
    private array $states = [];

    /**
     * @var array<string, Excuse>
     */
    private array $excuses = [];

    /**
     * @var array<string, SharedStreak>
     */
    private array $shared = [];

    /**
     * @var array<string, Reminder>
     */
    private array $reminders = [];

    #[Override]
    public function add(StreakGesture $gesture): bool
    {
        $key = json_encode([$gesture->streak, $gesture->activity], \JSON_THROW_ON_ERROR);

        if (isset($this->gestures[$key])) {
            return false;
        }

        $this->gestures[$key] = $gesture;

        return true;
    }

    #[Override]
    public function remove(string $activity): array
    {
        $removed = array_filter($this->gestures, static fn (StreakGesture $gesture): bool => $gesture->activity === $activity);
        $this->gestures = array_diff_key($this->gestures, $removed);

        return array_values($removed);
    }

    #[Override]
    public function units(string $streak, ResourceReference $member): array
    {
        $units = [];

        foreach ($this->gestures as $gesture) {
            if ($gesture->streak === $streak && $gesture->member->equals($member)) {
                $units[$gesture->unit] = $gesture->unit;
            }
        }

        sort($units);

        return $units;
    }

    #[Override]
    public function freeze(string $streak, ResourceReference $member, int $unit): bool
    {
        $key = json_encode([$streak, $member->toString(), $unit], \JSON_THROW_ON_ERROR);

        if (isset($this->frozen[$key])) {
            return false;
        }

        $this->frozen[$key] = [$streak, $member, $unit];

        return true;
    }

    #[Override]
    public function thaw(string $streak, ResourceReference $member, int $unit): bool
    {
        $key = json_encode([$streak, $member->toString(), $unit], \JSON_THROW_ON_ERROR);
        $frozen = isset($this->frozen[$key]);
        unset($this->frozen[$key]);

        return $frozen;
    }

    #[Override]
    public function frozen(string $streak, ResourceReference $member): array
    {
        $units = [];

        foreach ($this->frozen as [$name, $holder, $unit]) {
            if ($name === $streak && $holder->equals($member)) {
                $units[] = $unit;
            }
        }

        sort($units);

        return $units;
    }

    #[Override]
    public function pause(string $streak, ResourceReference $member, int $unit): bool
    {
        $key = json_encode([$streak, $member->toString(), $unit], \JSON_THROW_ON_ERROR);

        if (isset($this->paused[$key])) {
            return false;
        }

        $this->paused[$key] = [$streak, $member, $unit];

        return true;
    }

    #[Override]
    public function unpause(string $streak, ResourceReference $member, int $unit): bool
    {
        $key = json_encode([$streak, $member->toString(), $unit], \JSON_THROW_ON_ERROR);
        $paused = isset($this->paused[$key]);
        unset($this->paused[$key]);

        return $paused;
    }

    #[Override]
    public function paused(string $streak, ResourceReference $member): array
    {
        $units = [];

        foreach ($this->paused as [$name, $holder, $unit]) {
            if ($name === $streak && $holder->equals($member)) {
                $units[] = $unit;
            }
        }

        sort($units);

        return $units;
    }

    #[Override]
    public function excuse(Excuse $excuse): bool
    {
        if (isset($this->excuses[$excuse->key])) {
            return false;
        }

        $this->excuses[$excuse->key] = $excuse;

        return true;
    }

    #[Override]
    public function lift(string $key): bool
    {
        $kept = isset($this->excuses[$key]);
        unset($this->excuses[$key]);

        return $kept;
    }

    #[Override]
    public function excuses(): array
    {
        $excuses = $this->excuses;
        usort($excuses, static fn (Excuse $a, Excuse $b): int => [$a->from, $a->key] <=> [$b->from, $b->key]);

        return $excuses;
    }

    #[Override]
    public function share(SharedStreak $shared): bool
    {
        if (isset($this->shared[$shared->key])) {
            return false;
        }

        $this->shared[$shared->key] = $shared;

        return true;
    }

    #[Override]
    public function acceptShared(string $key, DateTimeImmutable $at): bool
    {
        $shared = $this->shared[$key] ?? null;

        if (!$shared instanceof SharedStreak || $shared->isAccepted()) {
            return false;
        }

        $this->shared[$key] = $shared->accepted($at);

        return true;
    }

    #[Override]
    public function unshare(string $key): bool
    {
        $kept = isset($this->shared[$key]);
        unset($this->shared[$key]);

        return $kept;
    }

    #[Override]
    public function shared(string $key): ?SharedStreak
    {
        return $this->shared[$key] ?? null;
    }

    #[Override]
    public function seeShared(string $key, int $current, ?int $lastActive): void
    {
        if (isset($this->shared[$key])) {
            $this->shared[$key] = $this->shared[$key]->seenAt($current, $lastActive);
        }
    }

    #[Override]
    public function aliveShared(string $streak): array
    {
        $alive = array_filter($this->shared, static fn (SharedStreak $shared): bool => $shared->streak === $streak && $shared->isAlive());
        ksort($alive, \SORT_STRING);

        return array_values($alive);
    }

    #[Override]
    public function sharedWith(ResourceReference $member): array
    {
        $shared = array_filter($this->shared, static fn (SharedStreak $shared): bool => $shared->involves($member));
        ksort($shared, \SORT_STRING);

        return array_values($shared);
    }

    #[Override]
    public function remind(Reminder $reminder): void
    {
        $this->reminders[$this->key($reminder->streak, $reminder->member)] = $reminder;
    }

    #[Override]
    public function markReminded(Reminder $read, int $unit): void
    {
        $key = $this->key($read->streak, $read->member);
        $kept = $this->reminders[$key] ?? null;

        if ($kept?->minutes === $read->minutes) {
            $this->reminders[$key] = $kept->toldFor($unit);
        }
    }

    #[Override]
    public function stopReminding(string $streak, ResourceReference $member): bool
    {
        $key = $this->key($streak, $member);
        $kept = isset($this->reminders[$key]);
        unset($this->reminders[$key]);

        return $kept;
    }

    #[Override]
    public function reminder(string $streak, ResourceReference $member): ?Reminder
    {
        return $this->reminders[$this->key($streak, $member)] ?? null;
    }

    #[Override]
    public function reminders(string $streak): array
    {
        $reminders = array_filter($this->reminders, static fn (Reminder $reminder): bool => $reminder->streak === $streak);
        usort($reminders, static fn (Reminder $a, Reminder $b): int => $a->member->toString() <=> $b->member->toString());

        return $reminders;
    }

    #[Override]
    public function state(string $streak, ResourceReference $member): ?StreakState
    {
        return $this->states[$this->key($streak, $member)] ?? null;
    }

    #[Override]
    public function save(StreakState $state): void
    {
        $this->states[$this->key($state->streak, $state->member)] = $state;
    }

    #[Override]
    public function discard(string $streak, ResourceReference $member): void
    {
        unset($this->states[$this->key($streak, $member)]);
    }

    #[Override]
    public function alive(string $streak, int $before): array
    {
        return array_values(array_filter($this->states, static fn (StreakState $state): bool => $state->streak === $streak && $state->isAlive() && $state->lastActive < $before));
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        $count = \count($this->gestures);
        $this->gestures = array_filter($this->gestures, static fn (StreakGesture $gesture): bool => $since instanceof DateTimeImmutable && $gesture->occurredAt < $since);

        return $count - \count($this->gestures);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        $count = $this->count();
        $this->gestures = array_filter($this->gestures, static fn (StreakGesture $gesture): bool => !$gesture->member->equals($member));
        $this->frozen = array_filter($this->frozen, static fn (array $frozen): bool => !$frozen[1]->equals($member));
        $this->paused = array_filter($this->paused, static fn (array $paused): bool => !$paused[1]->equals($member));
        $this->states = array_filter($this->states, static fn (StreakState $state): bool => !$state->member->equals($member));
        $this->shared = array_filter($this->shared, static fn (SharedStreak $shared): bool => !$shared->involves($member));
        $this->reminders = array_filter($this->reminders, static fn (Reminder $reminder): bool => !$reminder->member->equals($member));
        $excused = 0;

        foreach ($this->excuses as $key => $excuse) {
            if ($excuse->names($member)) {
                ++$excused;
                $without = $excuse->without($member);

                if ($without instanceof Excuse) {
                    $this->excuses[$key] = $without;
                } else {
                    unset($this->excuses[$key]);
                }
            }
        }

        return $count - $this->count() + $excused;
    }

    /**
     * Empties the store: a long-running process, such as a worker that serves one request after another, calls it
     * between two of them, so that each starts as a new process would.
     */
    public function reset(): void
    {
        $this->gestures = [];
        $this->frozen = [];
        $this->paused = [];
        $this->states = [];
        $this->excuses = [];
        $this->shared = [];
        $this->reminders = [];
    }

    private function count(): int
    {
        return \count($this->gestures) + \count($this->frozen) + \count($this->paused) + \count($this->states) + \count($this->shared) + \count($this->reminders);
    }

    private function key(string $streak, ResourceReference $member): string
    {
        return json_encode([$streak, $member->toString()], \JSON_THROW_ON_ERROR);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Projection;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakState;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The streaks as the projection keeps them: one that a member whose identifier differs by final spaces only already
 * has is logged and skipped, so that one member does not stop the projection for all.
 *
 * The keeper tells the observer of a streak begun before it saves it. The conflict is therefore looked for as soon as
 * it reads the state, and the units read next are none: it then has nothing to tell nor to save.
 */
final class SkippingStreakStore implements StreakStore
{
    /**
     * The streak and the member of the last state read, when another identifier has it.
     *
     * @var array{string, string}|null
     */
    private ?array $refused = null;

    public function __construct(
        private readonly StreakStore $streaks,
        private readonly SkippedIdentifiers $skipped,
    ) {
    }

    #[Override]
    public function state(string $streak, ResourceReference $member): ?StreakState
    {
        $this->refused = null;
        $state = $this->streaks->state($streak, $member);

        if (!$state instanceof StreakState && $this->streaks instanceof DbalStreakStore) {
            try {
                $this->streaks->assertStateFree($streak, $member);
            } catch (IdentifierTaken) {
                $this->refused = [$streak, $member->toString()];
                $this->log($streak, $member);
            }
        }

        return $state;
    }

    #[Override]
    public function units(string $streak, ResourceReference $member): array
    {
        return $this->refused === [$streak, $member->toString()] ? [] : $this->streaks->units($streak, $member);
    }

    /**
     * Another process may have saved the other member's state since this one was read.
     */
    #[Override]
    public function save(StreakState $state): void
    {
        try {
            $this->streaks->save($state);
        } catch (IdentifierTaken) {
            $this->log($state->streak, $state->member);
        }
    }

    #[Override]
    public function add(StreakGesture $gesture): bool
    {
        return $this->streaks->add($gesture);
    }

    #[Override]
    public function remove(string $activity): array
    {
        return $this->streaks->remove($activity);
    }

    #[Override]
    public function freeze(string $streak, ResourceReference $member, int $unit): bool
    {
        return $this->streaks->freeze($streak, $member, $unit);
    }

    #[Override]
    public function thaw(string $streak, ResourceReference $member, int $unit): bool
    {
        return $this->streaks->thaw($streak, $member, $unit);
    }

    #[Override]
    public function frozen(string $streak, ResourceReference $member): array
    {
        return $this->streaks->frozen($streak, $member);
    }

    #[Override]
    public function pause(string $streak, ResourceReference $member, int $unit): bool
    {
        return $this->streaks->pause($streak, $member, $unit);
    }

    #[Override]
    public function unpause(string $streak, ResourceReference $member, int $unit): bool
    {
        return $this->streaks->unpause($streak, $member, $unit);
    }

    #[Override]
    public function paused(string $streak, ResourceReference $member): array
    {
        return $this->streaks->paused($streak, $member);
    }

    #[Override]
    public function excuse(Excuse $excuse): bool
    {
        return $this->streaks->excuse($excuse);
    }

    #[Override]
    public function lift(string $key): bool
    {
        return $this->streaks->lift($key);
    }

    #[Override]
    public function excuses(): array
    {
        return $this->streaks->excuses();
    }

    #[Override]
    public function share(SharedStreak $shared): bool
    {
        return $this->streaks->share($shared);
    }

    #[Override]
    public function acceptShared(string $key, DateTimeImmutable $at): bool
    {
        return $this->streaks->acceptShared($key, $at);
    }

    #[Override]
    public function unshare(string $key): bool
    {
        return $this->streaks->unshare($key);
    }

    #[Override]
    public function shared(string $key): ?SharedStreak
    {
        return $this->streaks->shared($key);
    }

    #[Override]
    public function seeShared(string $key, int $current, ?int $lastActive): void
    {
        $this->streaks->seeShared($key, $current, $lastActive);
    }

    #[Override]
    public function aliveShared(string $streak): array
    {
        return $this->streaks->aliveShared($streak);
    }

    #[Override]
    public function sharedWith(ResourceReference $member): array
    {
        return $this->streaks->sharedWith($member);
    }

    #[Override]
    public function remind(Reminder $reminder): void
    {
        $this->streaks->remind($reminder);
    }

    #[Override]
    public function markReminded(Reminder $read, int $unit): void
    {
        $this->streaks->markReminded($read, $unit);
    }

    #[Override]
    public function stopReminding(string $streak, ResourceReference $member): bool
    {
        return $this->streaks->stopReminding($streak, $member);
    }

    #[Override]
    public function reminder(string $streak, ResourceReference $member): ?Reminder
    {
        return $this->streaks->reminder($streak, $member);
    }

    #[Override]
    public function reminders(string $streak): array
    {
        return $this->streaks->reminders($streak);
    }

    #[Override]
    public function discard(string $streak, ResourceReference $member): void
    {
        $this->streaks->discard($streak, $member);
    }

    #[Override]
    public function alive(string $streak, int $before): array
    {
        return $this->streaks->alive($streak, $before);
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        return $this->streaks->forget($since);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->streaks->eraseMember($member);
    }

    private function log(string $streak, ResourceReference $member): void
    {
        $this->skipped->log($member, \sprintf('the streak "%s"', $streak));
    }
}

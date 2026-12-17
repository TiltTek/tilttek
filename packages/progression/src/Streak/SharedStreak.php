<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * A streak two members keep together: it moves on only the days — or weeks — both make the gesture. One invites, the
 * other accepts; until then it counts nothing. Either may end it.
 *
 * It keeps the run it was last seen on, and the last unit both were active, to tell once when the run breaks.
 */
final readonly class SharedStreak
{
    public const int MAX_KEY_LENGTH = 255;

    /**
     * @param string   $key        what the application calls it, 1 to 255 bytes, such as the invitation's identifier
     * @param int      $current    the run it was last seen on; 0 before its first unit, and once broken
     * @param int|null $lastActive the last unit both members were active, as last seen
     *
     * @throws InvalidProgression
     */
    public function __construct(
        public string $key,
        public string $streak,
        public ResourceReference $inviter,
        public ResourceReference $invitee,
        public DateTimeImmutable $invitedAt,
        public ?DateTimeImmutable $acceptedAt = null,
        public int $current = 0,
        public ?int $lastActive = null,
    ) {
        if ('' === $key || \strlen($key) > self::MAX_KEY_LENGTH) {
            throw InvalidProgression::because(\sprintf('A shared streak key is 1 to %d bytes.', self::MAX_KEY_LENGTH));
        }

        Names::check($streak, 'streak');

        if ($inviter->equals($invitee)) {
            throw InvalidProgression::because('A member shares a streak with another member, not with themselves.');
        }
    }

    public function isAccepted(): bool
    {
        return $this->acceptedAt instanceof DateTimeImmutable;
    }

    public function involves(ResourceReference $member): bool
    {
        return $this->inviter->equals($member) || $this->invitee->equals($member);
    }

    public function accepted(DateTimeImmutable $at): self
    {
        return new self($this->key, $this->streak, $this->inviter, $this->invitee, $this->invitedAt, $at, $this->current, $this->lastActive);
    }

    /**
     * Whether the run it was last seen on is alive: only then can it break.
     */
    public function isAlive(): bool
    {
        return 0 < $this->current;
    }

    public function seenAt(int $current, ?int $lastActive): self
    {
        return new self($this->key, $this->streak, $this->inviter, $this->invitee, $this->invitedAt, $this->acceptedAt, $current, $lastActive);
    }
}

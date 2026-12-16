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
 */
final readonly class SharedStreak
{
    public const int MAX_KEY_LENGTH = 255;

    /**
     * @param string $key what the application calls it, 1 to 255 bytes, such as the invitation's identifier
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
        return new self($this->key, $this->streak, $this->inviter, $this->invitee, $this->invitedAt, $at);
    }
}

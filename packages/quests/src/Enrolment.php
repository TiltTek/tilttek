<?php

declare(strict_types=1);

namespace Tilttek\Quests;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;

/**
 * A member's decision about a quest: when they accepted it — under which team, for a team quest — and when they
 * abandoned it, if they did. A quest followed automatically has an enrolment only once the member abandons it.
 */
final readonly class Enrolment
{
    public function __construct(
        public string $quest,
        public ResourceReference $member,
        public DateTimeImmutable $acceptedAt,
        public ?ResourceReference $team = null,
        public ?DateTimeImmutable $abandonedAt = null,
    ) {
    }

    public function isAbandoned(): bool
    {
        return $this->abandonedAt instanceof DateTimeImmutable;
    }

    /**
     * Whether the member joined the quest under this team.
     */
    public function isUnder(ResourceReference $team): bool
    {
        return true === $this->team?->equals($team);
    }

    public function abandon(DateTimeImmutable $at): self
    {
        return new self($this->quest, $this->member, $this->acceptedAt, $this->team, $at);
    }

    /**
     * The time the member's activity counts for the quest: from their acceptance — from always, for a quest followed
     * automatically — until they abandoned it or its time limit ran out, whichever came first.
     */
    public function window(Quest $quest): Window
    {
        $deadline = $this->deadline($quest);
        $until = match (true) {
            !$deadline instanceof DateTimeImmutable => $this->abandonedAt,
            !$this->abandonedAt instanceof DateTimeImmutable => $deadline,
            default => min($deadline, $this->abandonedAt),
        };

        return new Window($quest->needsAcceptance() ? $this->acceptedAt : null, $until);
    }

    /**
     * When the member's time to accomplish the quest runs out: its time limit after their acceptance; null without a
     * time limit.
     */
    public function deadline(Quest $quest): ?DateTimeImmutable
    {
        return $quest->timeLimit instanceof DateInterval ? $this->acceptedAt->add($quest->timeLimit) : null;
    }

    /**
     * Whether the member's time ran out at that moment, without their abandoning the quest first.
     */
    public function hasExpired(Quest $quest, DateTimeImmutable $at): bool
    {
        $deadline = $this->deadline($quest);

        return !$this->isAbandoned() && $deadline instanceof DateTimeImmutable && $deadline <= $at;
    }

    /**
     * @return array{quest: string, member: string, accepted_at: string, team: ?string, abandoned_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'quest' => $this->quest,
            'member' => $this->member->toString(),
            'accepted_at' => $this->acceptedAt->format(DateTimeInterface::ATOM),
            'team' => $this->team?->toString(),
            'abandoned_at' => $this->abandonedAt?->format(DateTimeInterface::ATOM),
        ];
    }
}

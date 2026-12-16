<?php

declare(strict_types=1);

namespace Tilttek\Quests\Gathering;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;

/**
 * A member invited to a team quest that starts together, under a team: when, whether they lead the gathering — the
 * leader invites, answers by inviting and may start the quest early —, and their answer, once given.
 */
final readonly class Invitation
{
    public function __construct(
        public string $quest,
        public ResourceReference $team,
        public ResourceReference $member,
        public DateTimeImmutable $invitedAt,
        public bool $leads = false,
        public ?Answer $answer = null,
        public ?DateTimeImmutable $answeredAt = null,
    ) {
    }

    public function isAnswered(): bool
    {
        return $this->answer instanceof Answer;
    }

    public function isAccepted(): bool
    {
        return Answer::Accepted === $this->answer;
    }

    public function answer(Answer $answer, DateTimeImmutable $at): self
    {
        return new self($this->quest, $this->team, $this->member, $this->invitedAt, $this->leads, $answer, $at);
    }

    public function withLead(bool $leads): self
    {
        return new self($this->quest, $this->team, $this->member, $this->invitedAt, $leads, $this->answer, $this->answeredAt);
    }

    /**
     * @return array{quest: string, team: string, member: string, invited_at: string, leads: bool, answer: ?string, answered_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'quest' => $this->quest,
            'team' => $this->team->toString(),
            'member' => $this->member->toString(),
            'invited_at' => $this->invitedAt->format(DateTimeInterface::ATOM),
            'leads' => $this->leads,
            'answer' => $this->answer?->value,
            'answered_at' => $this->answeredAt?->format(DateTimeInterface::ATOM),
        ];
    }
}

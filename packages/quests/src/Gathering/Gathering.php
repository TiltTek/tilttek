<?php

declare(strict_types=1);

namespace Tilttek\Quests\Gathering;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * A team gathering for a quest that starts together: its invitations, by member, and when the quest started for the
 * team — null while it waits for an answer.
 */
final readonly class Gathering
{
    /**
     * @param list<Invitation> $invitations
     */
    public function __construct(
        public string $quest,
        public ResourceReference $team,
        public array $invitations,
        public ?DateTimeImmutable $startedAt = null,
    ) {
    }

    public function isStarted(): bool
    {
        return $this->startedAt instanceof DateTimeImmutable;
    }

    /**
     * The invitations still waiting for an answer.
     *
     * @return list<Invitation>
     */
    public function pending(): array
    {
        return array_values(array_filter($this->invitations, static fn (Invitation $invitation): bool => !$invitation->isAnswered()));
    }

    /**
     * The member who leads it, unless they were erased.
     */
    public function leader(): ?ResourceReference
    {
        return array_find($this->invitations, static fn (Invitation $invitation): bool => $invitation->leads)?->member;
    }
}

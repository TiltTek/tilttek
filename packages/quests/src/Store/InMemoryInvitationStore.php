<?php

declare(strict_types=1);

namespace Tilttek\Quests\Store;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Quests\Gathering\Invitation;

/**
 * The invitations in memory, forgotten with the process: for tests, scripts and examples.
 */
final class InMemoryInvitationStore implements InvitationStore
{
    /**
     * @var array<string, Invitation>
     */
    private array $invitations = [];

    #[Override]
    public function save(Invitation $invitation): void
    {
        $this->invitations[$this->key($invitation->quest, $invitation->member)] = $invitation;
    }

    #[Override]
    public function find(string $quest, ResourceReference $member): ?Invitation
    {
        return $this->invitations[$this->key($quest, $member)] ?? null;
    }

    #[Override]
    public function ofTeam(string $quest, ResourceReference $team): array
    {
        $invitations = array_filter($this->invitations, static fn (Invitation $invitation): bool => $invitation->quest === $quest && $invitation->team->equals($team));
        usort($invitations, static fn (Invitation $a, Invitation $b): int => $a->member->toString() <=> $b->member->toString());

        return $invitations;
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        $invitations = array_filter($this->invitations, static fn (Invitation $invitation): bool => $invitation->member->equals($member));
        usort($invitations, static fn (Invitation $a, Invitation $b): int => $a->quest <=> $b->quest);

        return $invitations;
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        $count = \count($this->invitations);
        $this->invitations = array_filter($this->invitations, static fn (Invitation $invitation): bool => !$invitation->member->equals($member));

        return $count - \count($this->invitations);
    }

    /**
     * Empties the store: a long-running process, such as a worker that serves one request after another, calls it
     * between two of them, so that each starts as a new process would.
     */
    public function reset(): void
    {
        $this->invitations = [];
    }

    private function key(string $quest, ResourceReference $member): string
    {
        return json_encode([$quest, $member->toString()], \JSON_THROW_ON_ERROR);
    }
}

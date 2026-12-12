<?php

declare(strict_types=1);

namespace Tilttek\Quests\Store;

use Phil\Resource\ResourceReference;
use Tilttek\Quests\Gathering\Invitation;

/**
 * Where the invitations to the team quests that start together are kept: one per quest and member.
 */
interface InvitationStore
{
    /**
     * Keeps the invitation, in place of the member's earlier one for the quest.
     */
    public function save(Invitation $invitation): void;

    public function find(string $quest, ResourceReference $member): ?Invitation;

    /**
     * The invitations of a team to a quest, by member.
     *
     * @return list<Invitation>
     */
    public function ofTeam(string $quest, ResourceReference $team): array;

    /**
     * The invitations of a member, by quest.
     *
     * @return list<Invitation>
     */
    public function ofMember(ResourceReference $member): array;

    /**
     * @return int how many invitations of the member were removed
     */
    public function eraseMember(ResourceReference $member): int;
}

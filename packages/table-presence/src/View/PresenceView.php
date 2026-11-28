<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\View;

use Tilttek\TablePresence\TableStatus;

/**
 * A table's presence as one viewer sees it at a moment: the table's status and label, whether it is closed, how many
 * members the viewer sees at the table, each member in order, and the version read.
 */
final readonly class PresenceView
{
    /**
     * @param list<MemberPresence> $members in the table's order
     */
    public function __construct(
        public string $table,
        public string $viewer,
        public TableStatus $status,
        public string $label,
        public bool $closed,
        public int $present,
        public array $members,
        public int $version,
    ) {
    }

    /**
     * The member's presence, or null when the table has no such member.
     */
    public function member(string $id): ?MemberPresence
    {
        return array_find($this->members, static fn (MemberPresence $member): bool => $member->member === $id);
    }

    /**
     * @return array{table: string, viewer: string, status: string, label: string, closed: bool, present: int, members: list<array{member: string, role: string, state: string, self: bool, backIn: ?int, connections: ?int}>, version: int}
     */
    public function toArray(): array
    {
        return [
            'table' => $this->table,
            'viewer' => $this->viewer,
            'status' => $this->status->value,
            'label' => $this->label,
            'closed' => $this->closed,
            'present' => $this->present,
            'members' => array_map(static fn (MemberPresence $member): array => $member->toArray(), $this->members),
            'version' => $this->version,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\View;

use Tilttek\TablePresence\PresenceState;
use Tilttek\TablePresence\Role;

/**
 * One member's presence as a viewer sees it: their role, their state, whether it is the viewer, the seconds until they
 * expect to be back from a break, and — for the viewer alone — their live connections. No moment of a last connection is
 * ever shown.
 */
final readonly class MemberPresence
{
    /**
     * @param ?int $backIn      the seconds until the member expects to be back, while on a break and before that moment
     * @param ?int $connections the viewer's live connections, null for every other member
     */
    public function __construct(
        public string $member,
        public Role $role,
        public PresenceState $state,
        public bool $self,
        public ?int $backIn = null,
        public ?int $connections = null,
    ) {
    }

    /**
     * Whether the viewer sees the member at the table: any state but offline.
     */
    public function isPresent(): bool
    {
        return PresenceState::Offline !== $this->state;
    }

    /**
     * @return array{member: string, role: string, state: string, self: bool, backIn: ?int, connections: ?int}
     */
    public function toArray(): array
    {
        return [
            'member' => $this->member,
            'role' => $this->role->value,
            'state' => $this->state->value,
            'self' => $this->self,
            'backIn' => $this->backIn,
            'connections' => $this->connections,
        ];
    }
}

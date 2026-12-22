<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

use DateInterval;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Tilttek\TablePresence\Contract\BlockList;
use Tilttek\TablePresence\Contract\PresenceObserver;
use Tilttek\TablePresence\Contract\PresenceStore;
use Tilttek\TablePresence\Event\AvailabilityChanged;
use Tilttek\TablePresence\Event\MemberAdmitted;
use Tilttek\TablePresence\Event\MemberArrived;
use Tilttek\TablePresence\Event\MemberLeft;
use Tilttek\TablePresence\Event\MemberRemoved;
use Tilttek\TablePresence\Event\PresenceEvent;
use Tilttek\TablePresence\Event\PresenceForgotten;
use Tilttek\TablePresence\Event\TableClosed;
use Tilttek\TablePresence\Event\TableOpened;
use Tilttek\TablePresence\Event\TableStatusChanged;
use Tilttek\TablePresence\Event\VisibilityChanged;
use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Exception\PresenceConflict;
use Tilttek\TablePresence\Exception\PresenceNotFound;
use Tilttek\TablePresence\Exception\PresenceRefused;
use Tilttek\TablePresence\Internal\Identifier;
use Tilttek\TablePresence\Internal\Millis;
use Tilttek\TablePresence\View\MemberPresence;
use Tilttek\TablePresence\View\PresenceView;

/**
 * The service of a table's presence: it opens a table, admits and removes members, counts their connections — once per
 * member however many tabs they open —, keeps a member who lost their last connection at the table through a grace
 * delay, lets a member say they are away or on a break and choose who sees them, sets the table's own status, erases a
 * member's presence, closes the table, and shows the presence to each viewer. It reads from the store, changes, keeps,
 * then tells the observer what happened, each fact once. It keeps no state between calls: everything is in the store,
 * and the time comes from the PSR-20 clock.
 *
 * The service trusts its caller to say who may do what: a member connects, says where they are and chooses who sees them
 * for themselves; the game master admits, removes, sets the status and closes.
 */
final readonly class Presence
{
    /** The longest break a member announces, in minutes: four hours. */
    public const int MAX_BREAK_MINUTES = 240;

    public function __construct(
        private PresenceStore $store,
        private ClockInterface $clock,
        private ?PresenceObserver $observer = null,
        private ?BlockList $blockList = null,
    ) {
    }

    /**
     * @throws InvalidPresence  when the identifier is not one
     * @throws PresenceNotFound when no table has it
     */
    public function table(string $id): Table
    {
        return $this->store->table(Identifier::check($id, 'a table')) ?? throw PresenceNotFound::table($id);
    }

    /**
     * Opens a table: its members are admitted, no one is at it yet, and each is shown as the policy says.
     *
     * @param array<array-key, Role> $members 1 to 40, by identifier, in order
     *
     * @throws InvalidPresence  when an identifier is not one, or the members are too few or too many
     * @throws PresenceRefused  when a table has the identifier
     * @throws PresenceConflict when a table of the identifier was kept meanwhile
     */
    public function open(string $id, array $members, PresencePolicy $policy = new PresencePolicy(), TableStatus $status = TableStatus::Gathering): Table
    {
        $admitted = [];
        foreach ($members as $member => $role) {
            $admitted[] = new Member((string) $member, $role, $policy->defaultVisibility);
        }

        $table = new Table($id, $admitted, $policy, $status);
        if ($this->store->table($id) instanceof Table) {
            throw PresenceRefused::because(\sprintf('A table has the identifier %s.', $id));
        }

        $kept = $this->store->save($table);
        $this->tell([new TableOpened($kept->id)]);

        return $kept;
    }

    /**
     * Admits a member, last, not yet at the table, shown as the policy says unless told otherwise.
     *
     * @throws InvalidPresence  when the identifier is not one, or the table is full
     * @throws PresenceNotFound when no table has the identifier
     * @throws PresenceRefused  when the table is closed, or the member is admitted already
     * @throws PresenceConflict when the table changed since it was read
     */
    public function admit(string $id, string $member, Role $role = Role::Player, ?Visibility $visibility = null): Table
    {
        $before = $this->editable($id);
        if ($before->member($member) instanceof Member) {
            throw PresenceRefused::because(\sprintf('The member %s is admitted already.', $member));
        }

        $changed = $before->withMembers([...$before->members, new Member($member, $role, $visibility ?? $before->policy->defaultVisibility)]);

        return $this->keep($changed, [new MemberAdmitted($before->id, $member)]);
    }

    /**
     * Removes a member and their presence: the table is told they left first, when it was told they arrived.
     *
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed, or the member is the last one
     * @throws PresenceConflict when the table changed since it was read
     */
    public function remove(string $id, string $member): Table
    {
        $before = $this->editable($id);
        $target = $this->member($before, $member);
        if (1 === \count($before->members)) {
            throw PresenceRefused::because('The last member of a table is not removed: close the table.');
        }

        $members = array_values(array_filter($before->members, static fn (Member $one): bool => $one->id !== $target->id));
        $events = $target->announced ? [new MemberLeft($before->id, $target->id)] : [];

        return $this->keep($before->withMembers($members), [...$events, new MemberRemoved($before->id, $target->id)]);
    }

    /**
     * Counts a connection of a member as live: a new one, or the heartbeat of a known one. Past the policy's most
     * connections, the one seen the longest ago is dropped. The table is told the member arrived when it was not told so
     * already: a reload within the grace delay, or a second tab, tells nothing.
     *
     * @throws InvalidPresence  when the connection's identifier is not one
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function connect(string $id, string $member, string $connection): Table
    {
        $before = $this->editable($id);
        $target = $this->member($before, $member);
        $now = $this->clock->now();
        $connections = array_values(array_filter($target->connections, static fn (Connection $one): bool => $one->id !== $connection));
        $connections[] = new Connection($connection, $now);
        while (\count($connections) > $before->policy->maxConnections) {
            /** @var non-empty-list<Connection> $connections more than the policy keeps, which is 1 at least */
            array_splice($connections, $this->oldest($connections), 1);
        }

        $changed = $target->withContact($connections, null, true);

        return $this->keep($before->withMember($changed), $target->announced ? [] : [new MemberArrived($before->id, $target->id)]);
    }

    /**
     * Closes a connection of a member. The member stays at the table through the grace delay when it was their last
     * one, so that a reload is not a departure; `sweep()` tells the table they left once it is over. An unknown
     * connection changes nothing.
     *
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function disconnect(string $id, string $member, string $connection): Table
    {
        $before = $this->editable($id);
        $target = $this->member($before, $member);
        if (!$target->connection($connection) instanceof Connection) {
            return $before;
        }

        $connections = array_values(array_filter($target->connections, static fn (Connection $one): bool => $one->id !== $connection));
        $changed = $target->withContact($connections, $this->clock->now(), $target->announced);

        return $this->keep($before->withMember($changed), []);
    }

    /**
     * Drops the connections whose heartbeat is over the timeout, and tells the table who left: the members without a
     * live connection whose grace delay is over. A member who leaves is here again for their next stay. An application
     * sweeps each open table every few seconds — from a scheduled message, say. A table where nothing is over, or a
     * closed one, does not change.
     *
     * @throws PresenceNotFound when no table has the identifier
     * @throws PresenceConflict when the table changed since it was read
     */
    public function sweep(string $id): Table
    {
        $before = $this->table($id);
        if ($before->closed) {
            return $before;
        }

        $now = Millis::of($this->clock->now());
        $members = [];
        $events = [];
        $changed = false;
        foreach ($before->members as $member) {
            $live = $member->live($now, $before->policy);
            $swept = $member;
            if (\count($live) !== \count($member->connections)) {
                $swept = $member->withContact($live, $member->lastContact($before->policy), $member->announced);
            }

            if ($swept->announced && !$swept->isOnline($now, $before->policy)) {
                $swept = $swept->forgotten();
                $events[] = new MemberLeft($before->id, $member->id);
            }

            $changed = $changed || $swept !== $member;
            $members[] = $swept;
        }

        return $changed ? $this->keep($before->withMembers($members), $events) : $before;
    }

    /**
     * Says where a member is: here, away, or on a break, with the minutes until they expect to be back. Saying the same
     * thing again changes nothing.
     *
     * @param ?int $breakMinutes 1 to 240, only on a break; null for a break without an expected return
     *
     * @throws InvalidPresence  when minutes come without a break, or out of their bounds
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function setAvailability(string $id, string $member, Availability $availability, ?int $breakMinutes = null): Table
    {
        if (null !== $breakMinutes && (Availability::OnBreak !== $availability || $breakMinutes < 1 || $breakMinutes > self::MAX_BREAK_MINUTES)) {
            throw InvalidPresence::because(\sprintf('The minutes until a return go with a break only, from 1 to %d.', self::MAX_BREAK_MINUTES));
        }

        $before = $this->editable($id);
        $target = $this->member($before, $member);
        $backAt = null === $breakMinutes ? null : $this->clock->now()->add(new DateInterval(\sprintf('PT%dM', $breakMinutes)));
        if ($availability === $target->availability && !$backAt instanceof DateTimeImmutable && !$target->backAt instanceof DateTimeImmutable) {
            return $before;
        }

        return $this->keep($before->withMember($target->withAvailability($availability, $backAt)), [new AvailabilityChanged($before->id, $target->id, $availability)]);
    }

    /**
     * Says who sees a member's presence: the table, the leads only, or nobody. Saying the same thing again changes
     * nothing.
     *
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function setVisibility(string $id, string $member, Visibility $visibility): Table
    {
        $before = $this->editable($id);
        $target = $this->member($before, $member);
        if ($visibility === $target->visibility) {
            return $before;
        }

        return $this->keep($before->withMember($target->withVisibility($visibility)), [new VisibilityChanged($before->id, $target->id, $visibility)]);
    }

    /**
     * Sets the table's own status and its label, trimmed. Setting the same again changes nothing.
     *
     * @throws InvalidPresence  when the label is longer than 80 characters or holds a control character
     * @throws PresenceNotFound when no table has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function setStatus(string $id, TableStatus $status, string $label = ''): Table
    {
        $before = $this->editable($id);
        $label = trim($label);
        if ($status === $before->status && $label === $before->label) {
            return $before;
        }

        return $this->keep($before->withStatus($status, $label), [new TableStatusChanged($before->id, $status)]);
    }

    /**
     * Erases a member's presence: their connections, their contact and what they said of themselves; they stay a member,
     * with their role and who sees them. The table is told they left first, when it was told they arrived. A member with
     * no presence to erase does not change.
     *
     * @throws PresenceNotFound when no table or member has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function forget(string $id, string $member): Table
    {
        $before = $this->editable($id);
        $target = $this->member($before, $member);
        if (!$target->hasPresence()) {
            return $before;
        }

        $events = $target->announced ? [new MemberLeft($before->id, $target->id)] : [];

        return $this->keep($before->withMember($target->forgotten()), [...$events, new PresenceForgotten($before->id, $target->id)]);
    }

    /**
     * Closes the table: every member's presence is erased — the table is told who left, in order —, and the table changes
     * no more.
     *
     * @throws PresenceNotFound when no table has the identifier
     * @throws PresenceRefused  when the table is closed
     * @throws PresenceConflict when the table changed since it was read
     */
    public function close(string $id): Table
    {
        $before = $this->editable($id);
        $events = [];
        foreach ($before->members as $member) {
            if ($member->announced) {
                $events[] = new MemberLeft($before->id, $member->id);
            }
        }

        $members = array_map(static fn (Member $member): Member => $member->forgotten(), $before->members);

        return $this->keep($before->closedWith($members), [...$events, new TableClosed($before->id)]);
    }

    /**
     * The members at the table now, ignoring who sees whom: for the server's own rules — whether the game master is
     * there, who may be given the scene —, never to be shown as it is.
     *
     * @return list<string>
     *
     * @throws PresenceNotFound when no table has the identifier
     */
    public function online(string $id): array
    {
        $table = $this->table($id);
        $now = Millis::of($this->clock->now());
        $online = [];
        foreach ($table->members as $member) {
            if ($member->isOnline($now, $table->policy)) {
                $online[] = $member->id;
            }
        }

        return $online;
    }

    /**
     * The presence now, as one member of the table sees it: a member hidden from the viewer, or who blocked them, is
     * offline to them; the viewer sees themselves as they are.
     *
     * @throws PresenceNotFound when no table or member has the identifier
     */
    public function view(string $id, string $viewer): PresenceView
    {
        $table = $this->table($id);
        $reader = $this->member($table, $viewer);
        $now = Millis::of($this->clock->now());
        $members = [];
        $present = 0;
        foreach ($table->members as $member) {
            $self = $member->id === $reader->id;
            $state = $self || $this->sees($reader, $member) ? $this->state($member, $now, $table->policy) : PresenceState::Offline;
            $backIn = PresenceState::OnBreak === $state && $member->backAt instanceof DateTimeImmutable ? $this->secondsUntil($member->backAt, $now) : null;
            $shown = new MemberPresence($member->id, $member->role, $state, $self, $backIn, $self ? \count($member->live($now, $table->policy)) : null);
            $present += $shown->isPresent() ? 1 : 0;
            $members[] = $shown;
        }

        return new PresenceView($table->id, $reader->id, $table->status, $table->label, $table->closed, $present, $members);
    }

    /**
     * Whether a viewer sees a member's presence: the member shows it to them, and did not block them.
     */
    private function sees(Member $viewer, Member $member): bool
    {
        $shown = match ($member->visibility) {
            Visibility::Table => true,
            Visibility::Leads => $viewer->role->leads(),
            Visibility::Nobody => false,
        };

        return $shown && true !== $this->blockList?->blocks($member->id, $viewer->id);
    }

    private function state(Member $member, int $now, PresencePolicy $policy): PresenceState
    {
        if (!$member->isOnline($now, $policy)) {
            return PresenceState::Offline;
        }

        return match ($member->availability) {
            Availability::Here => PresenceState::Online,
            Availability::Away => PresenceState::Away,
            Availability::OnBreak => PresenceState::OnBreak,
        };
    }

    /**
     * The seconds until a moment, rounded up; null once it is past.
     */
    private function secondsUntil(DateTimeImmutable $moment, int $now): ?int
    {
        $left = Millis::of($moment) - $now;

        return $left > 0 ? intdiv($left + 999, 1_000) : null;
    }

    /**
     * The index of the connection seen the longest ago, the first of them at equal moments.
     *
     * @param non-empty-list<Connection> $connections
     */
    private function oldest(array $connections): int
    {
        $oldest = array_key_first($connections);
        foreach ($connections as $index => $connection) {
            if (Millis::of($connection->lastSeen) < Millis::of($connections[$oldest]->lastSeen)) {
                $oldest = $index;
            }
        }

        return $oldest;
    }

    /**
     * @throws PresenceNotFound when the table has no such member
     */
    private function member(Table $table, string $id): Member
    {
        return $table->member($id) ?? throw PresenceNotFound::member($table->id, $id);
    }

    /**
     * @throws PresenceNotFound when no table has the identifier
     * @throws PresenceRefused  when the table is closed
     */
    private function editable(string $id): Table
    {
        $table = $this->table($id);
        if ($table->closed) {
            throw PresenceRefused::because(\sprintf('The table %s is closed.', $table->id));
        }

        return $table;
    }

    /**
     * @param list<PresenceEvent> $events
     */
    private function keep(Table $table, array $events): Table
    {
        $kept = $this->store->save($table);
        $this->tell($events);

        return $kept;
    }

    /**
     * @param list<PresenceEvent> $events
     */
    private function tell(array $events): void
    {
        foreach ($events as $event) {
            $this->observer?->notify($event);
        }
    }
}

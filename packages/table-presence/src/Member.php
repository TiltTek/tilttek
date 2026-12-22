<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

use DateInterval;
use DateTimeImmutable;
use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Internal\Identifier;
use Tilttek\TablePresence\Internal\Millis;

/**
 * A member of a table and their presence: their role, who sees them, what they say of themselves and when they expect to
 * be back from a break, their connections, when their last connection was closed, and whether the table was told they
 * arrived and not yet that they left.
 */
final readonly class Member
{
    /** @var list<Connection> */
    public array $connections;

    /**
     * @param ?DateTimeImmutable $backAt      when the member expects to be back, only while on a break
     * @param list<Connection>   $connections each identifier once, 16 at most
     * @param ?DateTimeImmutable $departedAt  when the member's last connection was closed, or null
     * @param bool               $announced   whether the table was told the member arrived, and not yet that they left
     *
     * @throws InvalidPresence when an identifier is not one, a connection comes twice, there are too many, or a return
     *                         is expected while not on a break
     */
    public function __construct(
        public string $id,
        public Role $role = Role::Player,
        public Visibility $visibility = Visibility::Table,
        public Availability $availability = Availability::Here,
        public ?DateTimeImmutable $backAt = null,
        array $connections = [],
        public ?DateTimeImmutable $departedAt = null,
        public bool $announced = false,
    ) {
        Identifier::check($id, 'a member');
        if (\count($connections) > PresencePolicy::MAX_CONNECTIONS) {
            throw InvalidPresence::because(\sprintf('A member keeps %d connections at most.', PresencePolicy::MAX_CONNECTIONS));
        }

        $seen = [];
        foreach ($connections as $connection) {
            if (isset($seen[$connection->id])) {
                throw InvalidPresence::because(\sprintf('The connection %s comes twice for the member %s.', $connection->id, $id));
            }

            $seen[$connection->id] = $connection;
        }

        if ($backAt instanceof DateTimeImmutable && Availability::OnBreak !== $availability) {
            throw InvalidPresence::because('A return is expected only from a member on a break.');
        }

        $this->connections = $connections;
    }

    /**
     * The connection, or null when the member has none of the identifier.
     */
    public function connection(string $id): ?Connection
    {
        return array_find($this->connections, static fn (Connection $connection): bool => $connection->id === $id);
    }

    /**
     * The connections whose last heartbeat came within the timeout, at a moment.
     *
     * @return list<Connection>
     */
    public function live(int $now, PresencePolicy $policy): array
    {
        $timeout = $policy->timeoutMillis();

        return array_values(array_filter($this->connections, static fn (Connection $connection): bool => $now - Millis::of($connection->lastSeen) <= $timeout));
    }

    /**
     * Whether the member counts as there at a moment: a live connection, or the end of their last contact — their last
     * connection closed, or the last heartbeat plus the timeout — within the grace delay.
     */
    public function isOnline(int $now, PresencePolicy $policy): bool
    {
        $last = $this->lastContact($policy);

        return $last instanceof DateTimeImmutable && $now - Millis::of($last) <= $policy->graceMillis();
    }

    /**
     * The end of the member's last contact, or null when they have none: the latest of their last connection closed and
     * of each connection's last heartbeat plus the timeout.
     */
    public function lastContact(PresencePolicy $policy): ?DateTimeImmutable
    {
        $last = $this->departedAt;
        foreach ($this->connections as $connection) {
            $end = $connection->lastSeen->add(new DateInterval(\sprintf('PT%dS', $policy->timeout)));
            if (!$last instanceof DateTimeImmutable || Millis::of($end) > Millis::of($last)) {
                $last = $end;
            }
        }

        return $last;
    }

    /**
     * Whether the member has any presence to erase: a connection, a contact, an announced stay, or something said of
     * themselves.
     */
    public function hasPresence(): bool
    {
        return [] !== $this->connections
            || $this->departedAt instanceof DateTimeImmutable
            || $this->announced
            || Availability::Here !== $this->availability;
    }

    /**
     * The member with other connections and contact.
     *
     * @param list<Connection> $connections
     */
    public function withContact(array $connections, ?DateTimeImmutable $departedAt, bool $announced): self
    {
        return new self($this->id, $this->role, $this->visibility, $this->availability, $this->backAt, $connections, $departedAt, $announced);
    }

    /**
     * The member saying something else of themselves.
     */
    public function withAvailability(Availability $availability, ?DateTimeImmutable $backAt): self
    {
        return new self($this->id, $this->role, $this->visibility, $availability, $backAt, $this->connections, $this->departedAt, $this->announced);
    }

    /**
     * The member shown to other viewers.
     */
    public function withVisibility(Visibility $visibility): self
    {
        return new self($this->id, $this->role, $visibility, $this->availability, $this->backAt, $this->connections, $this->departedAt, $this->announced);
    }

    /**
     * The member with no presence left: no connection, no contact, here, and not announced. Their role and who sees
     * them stay.
     */
    public function forgotten(): self
    {
        return new self($this->id, $this->role, $this->visibility);
    }
}

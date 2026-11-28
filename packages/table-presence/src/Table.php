<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Internal\Identifier;

/**
 * The presence at a table: its members in order with their presence, how presence is counted, the table's own status
 * and its label, whether it is closed, and its version in the store.
 */
final readonly class Table
{
    /** The most members of a table. */
    public const int MAX_MEMBERS = 40;

    /** The longest label of the table's status, in characters. */
    public const int MAX_LABEL = 80;

    /** A label: up to 80 characters, none of them a control, format or unassigned character. */
    private const string LABEL = '/^[^\p{C}]{0,80}$/uD';

    /** @var non-empty-list<Member> */
    public array $members;

    /**
     * @param list<Member> $members 1 to 40, each identifier once
     * @param string       $label   up to 80 characters, without control characters or surrounding spaces
     *
     * @throws InvalidPresence when an identifier is not one, a member comes twice, the members are too few or too many,
     *                         the label is not one, or the version is below 0
     */
    public function __construct(
        public string $id,
        array $members,
        public PresencePolicy $policy = new PresencePolicy(),
        public TableStatus $status = TableStatus::Gathering,
        public string $label = '',
        public bool $closed = false,
        public int $version = 0,
    ) {
        Identifier::check($id, 'a table');
        if ([] === $members || \count($members) > self::MAX_MEMBERS) {
            throw InvalidPresence::because(\sprintf('A table has 1 to %d members.', self::MAX_MEMBERS));
        }

        $seen = [];
        foreach ($members as $member) {
            if (isset($seen[$member->id])) {
                throw InvalidPresence::because(\sprintf('The member %s comes twice at the table.', $member->id));
            }

            $seen[$member->id] = $member;
        }

        if (1 !== preg_match(self::LABEL, $label) || trim($label) !== $label) {
            throw InvalidPresence::because(\sprintf('The label of a table is up to %d characters, without control characters or surrounding spaces.', self::MAX_LABEL));
        }

        if ($version < 0) {
            throw InvalidPresence::because('The version of a table is 0 or more.');
        }

        $this->members = $members;
    }

    /**
     * The member, or null when the table has none of the identifier.
     */
    public function member(string $id): ?Member
    {
        return array_find($this->members, static fn (Member $member): bool => $member->id === $id);
    }

    /**
     * The table with other members.
     *
     * @param list<Member> $members
     */
    public function withMembers(array $members): self
    {
        return new self($this->id, $members, $this->policy, $this->status, $this->label, $this->closed, $this->version);
    }

    /**
     * The table with one member changed.
     */
    public function withMember(Member $changed): self
    {
        return $this->withMembers(array_map(static fn (Member $one): Member => $one->id === $changed->id ? $changed : $one, $this->members));
    }

    /**
     * The table with another status and label.
     */
    public function withStatus(TableStatus $status, string $label): self
    {
        return new self($this->id, $this->members, $this->policy, $status, $label, $this->closed, $this->version);
    }

    /**
     * The table closed, with other members.
     *
     * @param list<Member> $members
     */
    public function closedWith(array $members): self
    {
        return new self($this->id, $members, $this->policy, $this->status, $this->label, true, $this->version);
    }

    public function withVersion(int $version): self
    {
        return new self($this->id, $this->members, $this->policy, $this->status, $this->label, $this->closed, $version);
    }
}

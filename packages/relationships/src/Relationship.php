<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use DateTimeImmutable;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Internal\Guard;

/**
 * A link between two parties of a campaign, oriented or mutual, with every attitude it went through, oldest first: the
 * current one is the last.
 */
final readonly class Relationship
{
    /** Changes kept for one link: a history read whole, on one page, stays bounded. */
    public const int MAX_CHANGES = 500;

    /**
     * @param list<string> $secrets the secrets a reader must know to see the link itself, beyond those of its two ends
     * @param list<Change> $history oldest first, never empty
     */
    private function __construct(
        public string $id,
        public string $campaign,
        public string $from,
        public string $to,
        public Direction $direction,
        public array $secrets,
        public array $history,
    ) {
    }

    /**
     * @param list<string> $secrets
     *
     * @throws InvalidRelationship when a value is out of its shape, or the link joins a party to itself
     */
    public static function begin(
        string $id,
        string $campaign,
        string $from,
        string $to,
        Direction $direction,
        Change $first,
        array $secrets = [],
    ): self {
        return self::fromHistory($id, $campaign, $from, $to, $direction, [$first], $secrets);
    }

    /**
     * The link as it was kept, with its whole history: how a store reads it back.
     *
     * @param list<Change> $history oldest first
     * @param list<string> $secrets
     *
     * @throws InvalidRelationship when a value is out of its shape, the link joins a party to itself, or the history is
     *                             empty, out of order or too long
     */
    public static function fromHistory(
        string $id,
        string $campaign,
        string $from,
        string $to,
        Direction $direction,
        array $history,
        array $secrets = [],
    ): self {
        Guard::identifier($id, 'a relationship');
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($from, 'a party');
        Guard::identifier($to, 'a party');

        if ($from === $to) {
            throw InvalidRelationship::because('A relationship joins two different parties.');
        }

        self::checkHistory($history);

        return new self($id, $campaign, $from, $to, $direction, Guard::secrets($secrets, 'A relationship'), $history);
    }

    /**
     * The link with one more step in its history.
     *
     * @throws InvalidRelationship when the change is dated before the last one, or the history is full
     */
    public function changed(Change $change): self
    {
        $history = [...$this->history, $change];
        self::checkHistory($history);

        return new self($this->id, $this->campaign, $this->from, $this->to, $this->direction, $this->secrets, $history);
    }

    /**
     * The link with other secrets, in place of those it has, and the same history.
     *
     * @param list<string> $secrets an empty list leaves only those of its two ends
     *
     * @throws InvalidRelationship when an identifier is out of its shape, or there are too many
     */
    public function withSecrets(array $secrets): self
    {
        return new self($this->id, $this->campaign, $this->from, $this->to, $this->direction, Guard::secrets($secrets, 'A relationship'), $this->history);
    }

    public function attitude(): Attitude
    {
        return $this->last()->attitude;
    }

    /**
     * The attitude the link had at that moment, or null when it did not exist yet.
     */
    public function attitudeAt(DateTimeImmutable $at): ?Attitude
    {
        foreach (array_reverse($this->history) as $change) {
            if ($change->at <= $at) {
                return $change->attitude;
            }
        }

        return null;
    }

    /** When the link began. */
    public function since(): DateTimeImmutable
    {
        return $this->history[0]->at;
    }

    /** When the link last changed, or began. */
    public function changedAt(): DateTimeImmutable
    {
        return $this->last()->at;
    }

    public function involves(string $party): bool
    {
        return $this->from === $party || $this->to === $party;
    }

    /**
     * The end that is not the party given; null when the party is at neither end.
     */
    public function otherEnd(string $party): ?string
    {
        return match ($party) {
            $this->from => $this->to,
            $this->to => $this->from,
            default => null,
        };
    }

    /**
     * Whether the link says what $from feels toward $to: a one-way link from the one to the other, or a mutual link
     * between them, either way round.
     */
    public function isFeltBy(string $from, string $to): bool
    {
        if ($this->from === $from && $this->to === $to) {
            return true;
        }

        return Direction::Mutual === $this->direction && $this->from === $to && $this->to === $from;
    }

    /**
     * Whether the two links cannot both be kept: they join the same two parties, and one of them is mutual or both are
     * felt the same way round.
     */
    public function excludes(self $other): bool
    {
        if (!$this->involves($other->from) || !$this->involves($other->to)) {
            return false;
        }

        return Direction::Mutual === $this->direction || Direction::Mutual === $other->direction || $this->from === $other->from;
    }

    /**
     * Whether the two are one link, hidden by the same secrets, whatever changes each has had since it began. A new link
     * that took the identifier of one that ended is another link.
     */
    public function isSameLinkAs(self $other): bool
    {
        return [$this->id, $this->campaign, $this->from, $this->to, $this->direction, $this->secrets]
            === [$other->id, $other->campaign, $other->from, $other->to, $other->direction, $other->secrets]
            && $this->history[0]->equals($other->history[0]);
    }

    /**
     * Whether the link is the other with exactly one more change, so that a store never loses a change another writer
     * kept in between, nor brings back a link ended meanwhile over a new one that took its identifier.
     */
    public function follows(self $other): bool
    {
        return $this->isSameLinkAs($other)
            && \count($this->history) === \count($other->history) + 1
            && array_all($other->history, fn (Change $change, int $step): bool => $change->equals($this->history[$step]));
    }

    /**
     * @param list<Change> $history
     *
     * @throws InvalidRelationship when the history is empty, out of order or too long
     */
    private static function checkHistory(array $history): void
    {
        if ([] === $history) {
            throw InvalidRelationship::because('A relationship has at least the change that began it.');
        }

        $previous = $history[0];

        foreach ($history as $change) {
            if ($change->at < $previous->at) {
                throw InvalidRelationship::because('A change is dated at or after the change before it.');
            }

            $previous = $change;
        }

        if (\count($history) > self::MAX_CHANGES) {
            throw InvalidRelationship::because(\sprintf('A relationship keeps %d changes at most.', self::MAX_CHANGES));
        }
    }

    private function last(): Change
    {
        return $this->history[\count($this->history) - 1];
    }
}

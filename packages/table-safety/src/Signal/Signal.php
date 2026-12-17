<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Signal;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Exception\InvalidAnswer;

/**
 * A signal raised at a table during play. An anonymous signal — the default — has no author: nothing, stored or
 * pushed, says who raised it. A named signal carries its author only at a table that chose named signals. An answer
 * names the check-in it answers, so that it counts for that one alone, whenever it arrives.
 */
final readonly class Signal
{
    /**
     * @param string  $id      32 hexadecimal characters, drawn at random
     * @param ?string $checkIn the identifier of the check-in an answer answers; null on any other signal, and on an
     *                         answer kept before answers named their check-in, which no tally counts
     */
    public function __construct(
        public string $id,
        public ResourceReference $table,
        public SignalKind $kind,
        public Audience $audience,
        public DateTimeImmutable $raisedAt,
        public ?ResourceReference $raisedBy = null,
        public ?DateTimeImmutable $acknowledgedAt = null,
        public ?string $checkIn = null,
    ) {
        if (!$this->isId($id)) {
            throw InvalidAnswer::because('A signal is identified by 32 hexadecimal characters.');
        }

        if (null !== $checkIn && (!$kind->isAnswer() || !$this->isId($checkIn))) {
            throw InvalidAnswer::because('Only an answer names a check-in, by its 32 hexadecimal characters.');
        }
    }

    public static function newId(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    public function isAnonymous(): bool
    {
        return !$this->raisedBy instanceof ResourceReference;
    }

    /**
     * Whether the game master saw the signal and said so.
     */
    public function isAcknowledged(): bool
    {
        return $this->acknowledgedAt instanceof DateTimeImmutable;
    }

    public function acknowledge(DateTimeImmutable $at): self
    {
        return new self($this->id, $this->table, $this->kind, $this->audience, $this->raisedAt, $this->raisedBy, $at, $this->checkIn);
    }

    /**
     * The signal without its author, as it stays once the author's data is erased.
     */
    public function anonymous(): self
    {
        return new self($this->id, $this->table, $this->kind, $this->audience, $this->raisedAt, null, $this->acknowledgedAt, $this->checkIn);
    }

    /**
     * What a viewer of the table is told: identifiers, the kind, the audience and the moments — the author's reference
     * only on a named signal.
     *
     * @return array{id: string, table: string, kind: string, audience: string, raised_at: string, raised_by: ?string, acknowledged_at: ?string, check_in: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'table' => $this->table->toString(),
            'kind' => $this->kind->value,
            'audience' => $this->audience->value,
            'raised_at' => $this->raisedAt->format(\DATE_ATOM),
            'raised_by' => $this->raisedBy?->toString(),
            'acknowledged_at' => $this->acknowledgedAt?->format(\DATE_ATOM),
            'check_in' => $this->checkIn,
        ];
    }

    private function isId(string $id): bool
    {
        return 1 === preg_match('/^[0-9a-f]{32}$/D', $id);
    }
}

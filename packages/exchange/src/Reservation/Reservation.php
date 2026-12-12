<?php

declare(strict_types=1);

namespace Tilttek\Exchange\Reservation;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;
use Tilttek\Exchange\Exception\InvalidExchange;
use Tilttek\Exchange\ExchangeKey;

/**
 * A member's reservation of a reward: the units, the points they cost in a currency, when it was made and when it
 * expires unless confirmed, where it stands and when it was settled, and the member it is a gift to — a streak freeze
 * offered to a friend —, who holds the units while the member pays. It is written `Paying`, before its points are
 * held, and becomes `Reserved` once they are. Its points are a hold of the ledger under `holdKey()`, captured when the
 * reservation is confirmed and released when it is cancelled or expires.
 */
final readonly class Reservation
{
    public function __construct(
        public ExchangeKey $key,
        public ResourceReference $member,
        public string $reward,
        public int $quantity,
        public int $amount,
        public string $currency,
        public DateTimeImmutable $reservedAt,
        public DateTimeImmutable $expiresAt,
        public ReservationStatus $status = ReservationStatus::Reserved,
        public ?DateTimeImmutable $settledAt = null,
        public ?ResourceReference $recipient = null,
    ) {
        if (true === $recipient?->equals($member)) {
            throw InvalidExchange::because(\sprintf('The reservation "%s" is a gift to another member, not to the one who pays.', $key->value));
        }

        if ($quantity < 1 || $amount < 1) {
            throw InvalidExchange::because(\sprintf('A reservation holds at least one unit for at least one point; "%s" holds %d for %d.', $key->value, $quantity, $amount));
        }

        if ($expiresAt <= $reservedAt) {
            throw InvalidExchange::because(\sprintf('The reservation "%s" expires before it is made.', $key->value));
        }

        if ($status->isOpen() === $settledAt instanceof DateTimeImmutable) {
            throw InvalidExchange::because(\sprintf('The reservation "%s" is settled when, and only when, it is no longer paying nor reserved.', $key->value));
        }
    }

    /**
     * Whether the reservation is the one asked for: the same member, reward, quantity and recipient.
     */
    public function asksFor(ResourceReference $member, string $reward, int $quantity, ?ResourceReference $recipient = null): bool
    {
        return $this->member->equals($member) && $this->reward === $reward && $this->quantity === $quantity && $this->holder()->equals($recipient ?? $member);
    }

    /**
     * Who holds the units: the recipient of a gift, otherwise the member who pays.
     */
    public function holder(): ResourceReference
    {
        return $this->recipient ?? $this->member;
    }

    /**
     * The reservation given to another recipient — `erased:member` in place of one erased —, or to none.
     */
    public function withRecipient(?ResourceReference $recipient): self
    {
        return new self($this->key, $this->member, $this->reward, $this->quantity, $this->amount, $this->currency, $this->reservedAt, $this->expiresAt, $this->status, $this->settledAt, $recipient);
    }

    /**
     * Whether the reservation is still paying or reserved past its lifetime.
     */
    public function isDue(DateTimeImmutable $now): bool
    {
        return $this->status->isOpen() && $this->expiresAt <= $now;
    }

    /**
     * The reservation in the status: confirmed, cancelled or expired at the moment, or reserved once its points are
     * paid.
     */
    public function settled(ReservationStatus $status, DateTimeImmutable $at): self
    {
        return new self($this->key, $this->member, $this->reward, $this->quantity, $this->amount, $this->currency, $this->reservedAt, $this->expiresAt, $status, $status->isOpen() ? null : $at, $this->recipient);
    }

    /**
     * The redemption account of the ledger the points go to: `reward:` and the reward's code.
     */
    public function redemption(): string
    {
        return 'reward:'.$this->reward;
    }

    /**
     * The key of the hold of the ledger that holds the reservation's points; a reservation made before holds spent
     * them under the same key.
     */
    public function holdKey(): string
    {
        return 'exchange:reservation:'.$this->key->value;
    }

    /**
     * The reservation as plain values, for an export or a log.
     *
     * @return array{key: string, member: string, reward: string, quantity: int, amount: int, currency: string, status: string, reserved_at: string, expires_at: string, settled_at: ?string, recipient: ?string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key->value,
            'member' => $this->member->toString(),
            'reward' => $this->reward,
            'quantity' => $this->quantity,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'reserved_at' => $this->reservedAt->format(DateTimeInterface::ATOM),
            'expires_at' => $this->expiresAt->format(DateTimeInterface::ATOM),
            'settled_at' => $this->settledAt?->format(DateTimeInterface::ATOM),
            'recipient' => $this->recipient?->toString(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Party;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Party\Exception\InvalidParty;

/**
 * A line of the party's ledger: coins or loot that moved, how many, who took or received them, and when. Lines are
 * numbered from 1 in each party, in the order they were written.
 *
 * For coins, the subject is the currency and the name is null; a distribution writes one line per member who received a
 * share. For loot, the subject is its key and the name the one it had then, so that a line still reads once the loot
 * is gone.
 */
final readonly class LedgerEntry
{
    /**
     * @param int                $number   1 or more, unique in its party
     * @param Change             $change   `Deposited`, `Withdrawn`, `Distributed`, `LootAdded`, `LootGiven` or `LootRemoved`
     * @param int                $quantity the coins, or how many of the loot, 1 or more
     * @param ?ResourceReference $member   who received the share, or who carries the loot after the act — for loot removed, who carried it —, null for the purse or the stash
     * @param ?ResourceReference $from     for loot given, who carried it before, null for the stash
     * @param ?ResourceReference $by       the reference that acted
     * @param bool               $erased   whether one of the references was erased: a null one may then have been a person
     */
    public function __construct(
        public ResourceReference $party,
        public int $number,
        public Change $change,
        public string $subject,
        public ?string $name,
        public int $quantity,
        public ?ResourceReference $member,
        public ?ResourceReference $from,
        public ?ResourceReference $by,
        public DateTimeImmutable $at,
        public bool $erased = false,
    ) {
        if ($number < 1) {
            throw InvalidParty::because(\sprintf('A line of a ledger is numbered from 1; %d is not.', $number));
        }

        match ($change) {
            Change::Deposited, Change::Withdrawn, Change::Distributed => $this->checkCoins($subject, $name, $quantity),
            Change::LootAdded, Change::LootGiven, Change::LootRemoved => $this->checkLoot($subject, $name, $quantity),
            default => throw InvalidParty::because(\sprintf('A ledger keeps the moves of coins and loot; "%s" is not one.', $change->value)),
        };
    }

    public function isCoins(): bool
    {
        return null === $this->name;
    }

    /**
     * The line without the reference wherever it stands; what moved, how many and when stay.
     */
    public function without(ResourceReference $reference): self
    {
        $keep = static fn (?ResourceReference $held): ?ResourceReference => true === $held?->equals($reference) ? null : $held;

        return new self($this->party, $this->number, $this->change, $this->subject, $this->name, $this->quantity, $keep($this->member), $keep($this->from), $keep($this->by), $this->at, $this->erased || $this->names($reference));
    }

    public function names(ResourceReference $reference): bool
    {
        return array_any([$this->member, $this->from, $this->by], static fn (?ResourceReference $held): bool => true === $held?->equals($reference));
    }

    private function checkCoins(string $currency, ?string $name, int $amount): void
    {
        Text::currency($currency);

        if (null !== $name) {
            throw InvalidParty::because('A line of a ledger about coins has no loot name.');
        }

        if ($amount < 1 || $amount > Purse::MAX_AMOUNT) {
            throw InvalidParty::because(\sprintf('An amount is 1 to %d coins; %d is not.', Purse::MAX_AMOUNT, $amount));
        }
    }

    private function checkLoot(string $key, ?string $name, int $quantity): void
    {
        Text::key($key, 'a loot entry');
        Text::name($name ?? '', 'A loot name', LootItem::MAX_NAME_LENGTH);

        if ($quantity < 1 || $quantity > LootItem::MAX_QUANTITY) {
            throw InvalidParty::because(\sprintf('A loot quantity is 1 to %d; %d is not.', LootItem::MAX_QUANTITY, $quantity));
        }
    }
}

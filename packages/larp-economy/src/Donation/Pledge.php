<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Tilttek\LarpEconomy\Exception\DonationRefused;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

/**
 * What a player offers for a need: 1 to 1000 lots of 1 to 10 000 units — a bag of four ribbons, two boxes of twelve
 * candles —, whole lots only, or divisible when any number of units may be taken. Once accepted, it names the units
 * taken; withdrawn or declined, it names none.
 */
final readonly class Pledge
{
    public const int MAX_LOTS = 1000;

    public const int MAX_LOT_SIZE = 10_000;

    public function __construct(
        public string $id,
        public string $need,
        public ResourceReference $donor,
        public int $lotSize,
        public int $lots,
        public bool $divisible,
        public DateTimeImmutable $offeredAt,
        public PledgeState $state = PledgeState::Offered,
        public int $accepted = 0,
    ) {
        Identifier::check($id, 'pledge');
        Identifier::check($need, 'need');

        if ($lotSize < 1 || $lotSize > self::MAX_LOT_SIZE) {
            throw InvalidLarpEconomy::because(\sprintf('A lot holds 1 to %d units; pledge "%s" offers lots of %d.', self::MAX_LOT_SIZE, $id, $lotSize));
        }

        if ($lots < 1 || $lots > self::MAX_LOTS) {
            throw InvalidLarpEconomy::because(\sprintf('A pledge offers 1 to %d lots; pledge "%s" offers %d.', self::MAX_LOTS, $id, $lots));
        }

        $taken = \in_array($state, [PledgeState::Accepted, PledgeState::Received], true);

        if ($taken !== ($accepted > 0)) {
            throw InvalidLarpEconomy::because(\sprintf('An accepted or received pledge names the units taken, any other none; pledge "%s" is %s with %d.', $id, $state->value, $accepted));
        }

        if ($accepted > $this->units() || (!$divisible && 0 !== $accepted % $lotSize)) {
            throw InvalidLarpEconomy::because(\sprintf('Pledge "%s" gives %d units, in whole lots of %d unless divisible; %d cannot be taken from it.', $id, $this->units(), $lotSize, $accepted));
        }
    }

    /**
     * Every unit offered: the lots times their size.
     */
    public function units(): int
    {
        return $this->lotSize * $this->lots;
    }

    /**
     * Orders pledges by the moment they were offered, then by identifier: the oldest first.
     */
    public static function olderFirst(self $a, self $b): int
    {
        return [$a->offeredAt, $a->id] <=> [$b->offeredAt, $b->id];
    }

    /**
     * The pledge accepted for some of its units, in whole lots unless it is divisible.
     *
     * @throws DonationRefused when the pledge is no longer offered
     */
    public function accept(int $units): self
    {
        $this->expect(PledgeState::Offered, 'accepted');

        if ($units < 1) {
            throw InvalidLarpEconomy::because(\sprintf('A pledge is accepted for at least one unit; %d is not.', $units));
        }

        return $this->with(PledgeState::Accepted, $units);
    }

    /**
     * The items of the accepted pledge received.
     *
     * @throws DonationRefused when the pledge is not accepted
     */
    public function receive(): self
    {
        $this->expect(PledgeState::Accepted, 'received');

        return $this->with(PledgeState::Received, $this->accepted);
    }

    /**
     * The pledge taken back by the player, before its items are received.
     *
     * @throws DonationRefused when the items are received or the pledge is set aside
     */
    public function withdraw(): self
    {
        return $this->setAside(PledgeState::Withdrawn);
    }

    /**
     * The pledge declined by the staff, before its items are received.
     *
     * @throws DonationRefused when the items are received or the pledge is set aside
     */
    public function decline(): self
    {
        return $this->setAside(PledgeState::Declined);
    }

    /**
     * Reads the form `toArray()` writes; the moment is RFC 3339, read back to the same text.
     *
     * @param array<mixed> $pledge
     */
    public static function fromArray(array $pledge): self
    {
        $id = $pledge['id'] ?? null;
        $need = $pledge['need'] ?? null;
        $donor = $pledge['donor'] ?? null;
        $lotSize = $pledge['lot_size'] ?? null;
        $lots = $pledge['lots'] ?? null;
        $divisible = $pledge['divisible'] ?? null;
        $offeredAt = $pledge['offered_at'] ?? null;
        $state = \is_string($pledge['state'] ?? null) ? PledgeState::tryFrom($pledge['state']) : null;
        $accepted = $pledge['accepted'] ?? null;

        if (!\is_string($id) || !\is_string($need) || !\is_string($donor) || !\is_int($lotSize) || !\is_int($lots) || !\is_bool($divisible) || !\is_string($offeredAt) || null === $state || !\is_int($accepted) || 9 !== \count($pledge)) {
            throw InvalidLarpEconomy::because('A pledge is read from its "id", "need", "donor", "lot_size", "lots", "divisible", "offered_at", "state" and "accepted", nothing else.');
        }

        $at = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339, $offeredAt);

        if (false === $at || $at->format(DateTimeInterface::RFC3339) !== $offeredAt) {
            throw InvalidLarpEconomy::because(\sprintf('"%s" is not an RFC 3339 moment such as "2026-12-03T10:00:00+00:00".', $offeredAt));
        }

        try {
            $reference = ResourceReference::fromString($donor);
        } catch (InvalidResource $invalidResource) {
            throw InvalidLarpEconomy::because($invalidResource->getMessage(), $invalidResource);
        }

        return new self($id, $need, $reference, $lotSize, $lots, $divisible, $at, $state, $accepted);
    }

    /**
     * @return array{id: string, need: string, donor: string, lot_size: int, lots: int, divisible: bool, offered_at: string, state: string, accepted: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'need' => $this->need,
            'donor' => $this->donor->toString(),
            'lot_size' => $this->lotSize,
            'lots' => $this->lots,
            'divisible' => $this->divisible,
            'offered_at' => $this->offeredAt->format(DateTimeInterface::RFC3339),
            'state' => $this->state->value,
            'accepted' => $this->accepted,
        ];
    }

    private function setAside(PledgeState $state): self
    {
        if (!\in_array($this->state, [PledgeState::Offered, PledgeState::Accepted], true)) {
            throw DonationRefused::because(\sprintf('Pledge "%s" is %s; only an offered or accepted pledge is %s.', $this->id, $this->state->value, $state->value));
        }

        return $this->with($state, 0);
    }

    private function expect(PledgeState $state, string $step): void
    {
        if ($state !== $this->state) {
            throw DonationRefused::because(\sprintf('Pledge "%s" is %s; only an %s pledge is %s.', $this->id, $this->state->value, $state->value, $step));
        }
    }

    private function with(PledgeState $state, int $accepted): self
    {
        return new self($this->id, $this->need, $this->donor, $this->lotSize, $this->lots, $this->divisible, $this->offeredAt, $state, $accepted);
    }
}

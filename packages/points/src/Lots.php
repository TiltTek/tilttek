<?php

declare(strict_types=1);

namespace Tilttek\Points;

use DateTimeImmutable;

/**
 * What is left of each credit to a member's account in one currency, the movements applied in the order the ledger
 * wrote them.
 *
 * Each credit opens a lot that expires its currency's lifetime after the credit's moment. A debit that names a lot —
 * the reversal of the points an activity earned, the expiry of a lot — takes from that lot first; every debit then
 * takes from the oldest lots still alive at its moment, then from the oldest of the others. What no lot covers is a
 * debt, which the next credits pay before opening a lot: a cancellation may leave a balance below zero, and the
 * points earned next fill it first.
 *
 * A hold takes its points from the lots as a debit does, and remembers what it took from each; the points it releases
 * go back to those lots, newest first, so that a hold never renews a credit's lifetime. What the hold took that no
 * lot covered comes back as a credit.
 */
final class Lots
{
    /**
     * @var array<int, Lot>
     */
    private array $lots = [];

    private int $debt = 0;

    /**
     * What each open hold took from each lot, by the key of its `Held` movement, oldest lot first. PHP turns a numeric
     * key, a hold named "123", into an integer.
     *
     * @var array<array-key, list<Lot>>
     */
    private array $holds = [];

    public function __construct(
        private readonly Account $account,
        private readonly Currency $currency,
    ) {
    }

    /**
     * The lots as a checkpoint kept them, each lot's end computed again from the currency's lifetime.
     */
    public static function resume(LotsCheckpoint $checkpoint, Currency $currency): self
    {
        $lots = new self($checkpoint->account, $currency);
        $lots->debt = $checkpoint->debt;
        $lots->holds = $checkpoint->holds;

        foreach ($checkpoint->lots as $lot) {
            $lots->lots[] = new Lot($lot->key, $lot->creditedAt, $lot->remaining, $currency->expiresAt($lot->creditedAt));
        }

        return $lots;
    }

    public function apply(LedgerEntry $entry): void
    {
        $movement = $entry->movement;

        if ($movement->currency !== $this->currency->code) {
            return;
        }

        if ($movement->credit->equals($this->account)) {
            $this->credit($movement);
        } elseif ($movement->debit->equals($this->account)) {
            $taken = $this->debit($movement->amount, $movement->reverses, $movement->occurredAt);

            if (MovementKind::Held === $movement->kind) {
                $this->holds[$movement->key->value] = $taken;
            }
        }
    }

    /**
     * The keys of the `Held` movements whose takings the lots remember, until their release.
     *
     * @return list<string>
     */
    public function holds(): array
    {
        return array_map(static fn (int|string $key): string => (string) $key, array_keys($this->holds));
    }

    /**
     * Forgets what a hold took, once nothing of it can be released any more: captured in full.
     */
    public function forget(string $heldKey): void
    {
        unset($this->holds[$heldKey]);
    }

    /**
     * The lots with points left, oldest first.
     *
     * @return list<Lot>
     */
    public function open(): array
    {
        return array_values(array_filter($this->sorted(), static fn (Lot $lot): bool => $lot->remaining > 0));
    }

    /**
     * The balance the lots stand for: the points left in them, less the debt.
     */
    public function balance(): int
    {
        return array_sum(array_map(static fn (Lot $lot): int => $lot->remaining, $this->lots)) - $this->debt;
    }

    /**
     * The lots as they stand once the entries up to the position are applied, for the ledger to keep.
     */
    public function checkpoint(int $position): LotsCheckpoint
    {
        return new LotsCheckpoint($this->account, $this->currency->code, $position, $this->open(), $this->debt, $this->holds);
    }

    /**
     * What no lot covered, which the next credits pay first.
     */
    public function debt(): int
    {
        return $this->debt;
    }

    /**
     * Pays the debt first, then opens a lot with the rest — empty when the debt took it all.
     */
    private function credit(Movement $movement): void
    {
        $amount = $movement->amount;

        if (MovementKind::Released === $movement->kind && $movement->reverses instanceof MovementKey) {
            $amount = $this->restore($movement->reverses->value, $amount);
        }

        if ($amount < 1) {
            return;
        }

        $paid = min($this->debt, $amount);
        $this->debt -= $paid;
        $this->lots[] = new Lot($movement->key, $movement->occurredAt, $amount - $paid, $this->currency->expiresAt($movement->occurredAt));
    }

    /**
     * Puts what the hold took back in its lots, newest first — what was captured came from the oldest —, and forgets
     * the hold; returns what is left of the amount, which no lot took.
     */
    private function restore(string $heldKey, int $amount): int
    {
        foreach (array_reverse($this->holds[$heldKey] ?? []) as $taking) {
            $back = min($amount, $taking->remaining);
            $amount -= $back;
            $this->giveBack($taking, $back);
        }

        unset($this->holds[$heldKey]);

        return $amount;
    }

    private function giveBack(Lot $taking, int $amount): void
    {
        if ($amount < 1) {
            return;
        }

        foreach ($this->lots as $index => $lot) {
            if ($lot->key->equals($taking->key)) {
                $this->lots[$index] = $lot->take(-$amount);

                return;
            }
        }

        $this->lots[] = new Lot($taking->key, $taking->creditedAt, $amount, $this->currency->expiresAt($taking->creditedAt));
    }

    /**
     * Takes the amount from the lots; returns what it took from each, oldest first by the order it took them.
     *
     * @return list<Lot>
     */
    private function debit(int $amount, ?MovementKey $target, DateTimeImmutable $moment): array
    {
        $taken = [];

        foreach ($this->lots as $index => $lot) {
            if ($target instanceof MovementKey && $lot->key->equals($target)) {
                $amount = $this->takeFrom($index, $amount, $taken);
            }
        }

        foreach ([true, false] as $liveOnly) {
            foreach ($this->sortedIndexes() as $index) {
                if (!$liveOnly || $this->lots[$index]->isLiveAt($moment)) {
                    $amount = $this->takeFrom($index, $amount, $taken);
                }
            }
        }

        $this->debt += $amount;

        return $taken;
    }

    /**
     * Takes what it can of the amount from the lot, noted in `$taken`; returns what is left to take.
     *
     * @param list<Lot> $taken
     */
    private function takeFrom(int $index, int $amount, array &$taken): int
    {
        $lot = $this->lots[$index];
        $share = min($amount, $lot->remaining);

        if ($share > 0) {
            $this->lots[$index] = $lot->take($share);
            $taken[] = new Lot($lot->key, $lot->creditedAt, $share, null);
        }

        return $amount - $share;
    }

    /**
     * @return list<Lot>
     */
    private function sorted(): array
    {
        return array_map(fn (int $index): Lot => $this->lots[$index], $this->sortedIndexes());
    }

    /**
     * The indexes of the lots, oldest credit first; credits of the same moment in the order they were written.
     *
     * @return list<int>
     */
    private function sortedIndexes(): array
    {
        $indexes = array_keys($this->lots);
        usort($indexes, fn (int $a, int $b): int => [$this->lots[$a]->creditedAt, $a] <=> [$this->lots[$b]->creditedAt, $b]);

        return $indexes;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Points;

use DateInterval;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\Exception\LedgerContention;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Exception\PointsException;
use Tilttek\Points\Exception\UnknownCurrency;
use Tilttek\Points\Exception\UnknownMovement;
use Tilttek\Points\Ledger\Ledger;

/**
 * The points of the members, in one object: balances and histories, the movements the application decides — grants,
 * revocations, spendings, refunds, transfers, holds, resets —, the expiry and its notices, and the erasure of a member. The points earned from
 * the activity are written by `PointsProjection`.
 *
 * ```php
 * $points->balance($member);                                        // 120
 * $points->spend($member, 100, 'order:2026-0193:redeem', 'order:2026-0193');
 * $points->transfer($member, $friend, 10, 'gift:2026-11-07:44');
 * $points->hold($member, 50, 'challenge:12:prize');                // available 120 → 70, total stays 120
 * $points->capture('challenge:12:prize', 'challenge:12');           // or payOut() to members, or release()
 * $points->expiring($member, new DateInterval('P7D'))?->amount();    // what expires within a week, for a notice
 * $points->reset($member, 'reset:2026-12-11');                       // back to zero, the history kept
 * ```
 *
 * Each operation the application decides takes its key: the same call made twice moves the points once. A spending and
 * a transfer never make a balance negative, and the credits due to expire are expired before they are checked.
 */
final readonly class Points
{
    public const int MAX_HISTORY = 1000;

    public const int DEFAULT_BATCH_SIZE = 500;

    /**
     * How many times the expiry reads the lots again when another movement of the account is written meanwhile.
     */
    public const int EXPIRY_ATTEMPTS = 5;

    /**
     * The issuance a reset gives the points back to, and clears a debt from.
     */
    public const string RESET_SOURCE = 'reset';

    public function __construct(
        private Ledger $ledger,
        private ClockInterface $clock,
        private Currencies $currencies,
        private int $batchSize = self::DEFAULT_BATCH_SIZE,
    ) {
        if ($batchSize < 1) {
            throw InvalidPoints::because(\sprintf('A batch holds at least one entry; %d is not a batch size.', $batchSize));
        }
    }

    /**
     * The member's available balance in the currency, the default one when none is named: what a spending, a transfer
     * or a hold may take. The points held are left out until they are released.
     *
     * @throws UnknownCurrency
     */
    public function balance(ResourceReference $member, ?string $currency = null): int
    {
        return $this->ledger->balance(Account::member($member), $this->currencies->get($currency)->code);
    }

    /**
     * The member's points held in the currency and not yet captured or released.
     *
     * @throws UnknownCurrency
     */
    public function held(ResourceReference $member, ?string $currency = null): int
    {
        return $this->ledger->held(Account::member($member), $this->currencies->get($currency)->code);
    }

    /**
     * The member's total balance in the currency: the available balance and the points held.
     *
     * @throws UnknownCurrency
     */
    public function total(ResourceReference $member, ?string $currency = null): int
    {
        return $this->balance($member, $currency) + $this->held($member, $currency);
    }

    /**
     * What the member earned in the currency from these sources — the names of the earning rules, of the manual grants
     * that count —, net of what was reversed or deducted, spent or not: the milestone a badge opened by earned points
     * reads, where a transfer from another member, a refund or a reset never counts.
     *
     * @param list<string> $sources
     *
     * @throws UnknownCurrency
     */
    public function earned(ResourceReference $member, array $sources, ?string $currency = null): int
    {
        $code = $this->currencies->get($currency)->code;
        $account = Account::member($member);

        return array_sum(array_map(fn (string $source): int => $this->ledger->net($account, Account::issuance($source), $code), array_unique($sources)));
    }

    /**
     * The member's movements after a position, in the currency or in all of them, oldest first.
     *
     * @return list<LedgerEntry>
     *
     * @throws InvalidPoints when the position is negative or the limit is not 1 to 1000
     */
    public function history(ResourceReference $member, ?string $currency = null, int $after = 0, int $limit = 50): array
    {
        if ($limit > self::MAX_HISTORY) {
            throw InvalidPoints::because(\sprintf('A history holds at most %d movements; %d is too many.', self::MAX_HISTORY, $limit));
        }

        return $this->ledger->statement(Account::member($member), null === $currency ? null : $this->currencies->get($currency)->code, $after, $limit);
    }

    /**
     * Gives the member points by hand, issued from the source: a contest won, a correction, a welcome gift.
     *
     * @throws MovementConflict
     */
    public function grant(ResourceReference $member, int $amount, string $key, string $source = 'manual', ?string $currency = null): Recorded
    {
        return $this->ledger->append($this->decided($key, MovementKind::Granted, $currency, Account::issuance($source), Account::member($member), $amount), $this->clock->now());
    }

    /**
     * Takes points back by hand, to the source: a correction recorded as it is, even when it leaves the balance below
     * zero, since it is no exchange.
     *
     * @throws MovementConflict
     */
    public function revoke(ResourceReference $member, int $amount, string $key, string $source = 'manual', ?string $currency = null): Recorded
    {
        return $this->ledger->append($this->decided($key, MovementKind::Revoked, $currency, Account::member($member), Account::issuance($source), $amount), $this->clock->now());
    }

    /**
     * Spends the member's points on a redemption — a reward, a discount, a reservation —, named like `reward:12`.
     *
     * @throws InsufficientPoints when the balance, once the credits due have expired, does not cover the amount
     * @throws MovementConflict
     */
    public function spend(ResourceReference $member, int $amount, string $key, string $redemption, ?string $currency = null): Recorded
    {
        $movement = $this->decided($key, MovementKind::Spent, $currency, Account::member($member), Account::redemption($redemption), $amount);
        $this->expire($member, $movement->currency);

        return $this->ledger->appendCovered($movement, $this->clock->now());
    }

    /**
     * Gives back the points of a spending, once: a reservation cancelled, a reward that could not be delivered. The
     * points come back as a new credit, whose lifetime starts now.
     *
     * @throws UnknownMovement when no spending is written under the key
     */
    public function refund(string $spendingKey): Recorded
    {
        $spending = $this->ledger->find(MovementKey::decided($spendingKey))?->movement;

        if (!$spending instanceof Movement || MovementKind::Spent !== $spending->kind) {
            throw UnknownMovement::because(\sprintf('No spending is written under the key "%s".', $spendingKey));
        }

        return $this->ledger->append(new Movement(
            MovementKey::derived('refund', $spendingKey),
            MovementKind::Refunded,
            $spending->currency,
            $spending->credit,
            $spending->debit,
            $spending->amount,
            $this->clock->now(),
            reverses: $spending->key,
        ), $this->clock->now());
    }

    /**
     * Gives points from one member to another, when the application allows it.
     *
     * @throws InsufficientPoints when the giver's balance, once the credits due have expired, does not cover the amount
     * @throws MovementConflict
     */
    public function transfer(ResourceReference $from, ResourceReference $to, int $amount, string $key, ?string $currency = null): Recorded
    {
        $movement = $this->decided($key, MovementKind::Transferred, $currency, Account::member($from), Account::member($to), $amount);
        $this->expire($from, $movement->currency);

        return $this->ledger->appendCovered($movement, $this->clock->now());
    }

    /**
     * Holds points out of the member's available balance, under the key — a reservation, a prize in escrow —, until
     * they are captured or released. The points stay in the total balance, and in their lots: released, they keep
     * their lifetime.
     *
     * @throws InsufficientPoints when the available balance, once the credits due have expired, does not cover the amount
     * @throws MovementConflict
     */
    public function hold(ResourceReference $member, int $amount, string $key, ?string $currency = null): Recorded
    {
        $movement = $this->decided($key, MovementKind::Held, $currency, Account::member($member), Account::hold($key), $amount);
        $this->expire($member, $movement->currency);

        return $this->ledger->appendCovered($movement, $this->clock->now());
    }

    /**
     * What is left of the hold: what it held, less what was captured or released.
     *
     * @throws UnknownMovement when no hold is written under the key
     */
    public function heldUnder(string $holdKey): int
    {
        $held = $this->heldMovement($holdKey);

        return $this->ledger->balance($held->credit, $held->currency);
    }

    /**
     * Captures what is left of the hold for a redemption, named like `reward:12`: the points are spent. Capturing
     * again returns the same entry; null when nothing is left, the hold released or paid out.
     *
     * @throws UnknownMovement    when no hold is written under the key
     * @throws InsufficientPoints when a payout written meanwhile left less than was read
     */
    public function capture(string $holdKey, string $redemption): ?Recorded
    {
        return $this->settle($holdKey, 'capture', MovementKind::Captured, Account::redemption($redemption));
    }

    /**
     * Pays part of the hold to a member — the winner of a challenge, the hunter of a bounty —, under a key of its own.
     *
     * @throws UnknownMovement    when no hold is written under the hold key
     * @throws InsufficientPoints when what is left of the hold does not cover the amount
     * @throws MovementConflict
     */
    public function payOut(string $holdKey, ResourceReference $member, int $amount, string $key): Recorded
    {
        $held = $this->heldMovement($holdKey);
        $now = $this->clock->now();

        return $this->ledger->appendCovered(new Movement(MovementKey::decided($key), MovementKind::Captured, $held->currency, $held->credit, Account::member($member), $amount, $now, reverses: $held->key), $now);
    }

    /**
     * Gives what is left of the hold back to the member, into the lots it was taken from. Releasing again returns the
     * same entry; null when nothing is left, the hold captured or paid out in full.
     *
     * @throws UnknownMovement    when no hold is written under the key
     * @throws InsufficientPoints when a payout written meanwhile left less than was read
     */
    public function release(string $holdKey): ?Recorded
    {
        $held = $this->heldMovement($holdKey);

        return $this->settle($holdKey, 'release', MovementKind::Released, $held->debit);
    }

    /**
     * Expires the member's credits whose lifetime has ended, first in first out, each by a movement of its own dated
     * at the end of its lifetime; returns how many points expired. Nothing expires in a currency without a lifetime.
     *
     * The lots are read from the checkpoint the ledger kept and the entries written after it, and each expiry is
     * written only if no other entry of the account was written since they were read — a spending that slipped in
     * between is applied to the lots, which are read again, so that the points are never taken twice.
     *
     * @throws LedgerContention when the account changed during each attempt
     */
    public function expire(ResourceReference $member, ?string $currency = null): int
    {
        $currency = $this->currencies->get($currency);

        if (!$currency->lifetime instanceof DateInterval) {
            return 0;
        }

        $account = Account::member($member);

        for ($attempt = 1; $attempt <= self::EXPIRY_ATTEMPTS; ++$attempt) {
            $expired = $this->expireLots($account, $currency);

            if (null !== $expired) {
                return $expired;
            }
        }

        throw LedgerContention::on($account, $currency->code, self::EXPIRY_ATTEMPTS);
    }

    /**
     * The member's points in the currency that expire after now and within the period, for a notice; null when none
     * do, or the currency has no lifetime. The credits already due are left to the expiry.
     *
     * @throws InvalidPoints when the period is not after now
     */
    public function expiring(ResourceReference $member, DateInterval $within, ?string $currency = null): ?ExpiryNotice
    {
        $currency = $this->currencies->get($currency);
        $now = $this->clock->now();
        $until = $this->noticeEnd($now, $within);

        if (!$currency->lifetime instanceof DateInterval) {
            return null;
        }

        $account = Account::member($member);
        [$lots] = $this->replay($account, $currency, $this->ledger->keptLots($account, $currency->code));

        if (!$this->holds($lots, $account, $currency)) {
            [$lots] = $this->replay($account, $currency, null);
        }

        $due = array_values(array_filter($lots->open(), static fn (Lot $lot): bool => $lot->expiresAt > $now && $lot->expiresAt <= $until));

        return [] === $due ? null : new ExpiryNotice($member, $currency->code, $due);
    }

    /**
     * The notices of every member whose points expire within the period, in every currency with a lifetime: the task
     * a scheduler runs before the expiry, the notice sent by the application. Each run finds the same points again
     * until they expire or are spent: the application tells a member once per credit.
     *
     * @return list<ExpiryNotice>
     *
     * @throws InvalidPoints when the period is not after now
     */
    public function expiryNotices(DateInterval $within): array
    {
        $now = $this->clock->now();
        $until = $this->noticeEnd($now, $within);
        $notices = [];

        foreach ($this->currencies->all() as $currency) {
            if (!$currency->lifetime instanceof DateInterval) {
                continue;
            }

            foreach ($this->ledger->membersCreditedBefore($currency->code, $until->sub($currency->lifetime)) as $account) {
                $member = $account->memberReference();
                $notice = $member instanceof ResourceReference ? $this->expiring($member, $within, $currency->code) : null;

                if ($notice instanceof ExpiryNotice) {
                    $notices[] = $notice;
                }
            }
        }

        return $notices;
    }

    /**
     * Brings the member's available balance in the currency back to zero by one movement, the history kept — a new
     * start, a personal season, at the member's request —: the points left go back to the `reset` issuance, and a
     * debt is cleared from it. The credits due expire first; the points held stay with their hold. Resetting again
     * under the key returns the same entry; null when the balance is zero already.
     *
     * @throws InsufficientPoints when a spending written meanwhile left less than was read
     * @throws MovementConflict   when the key is written for another movement
     */
    public function reset(ResourceReference $member, string $key, ?string $currency = null): ?Recorded
    {
        $code = $this->currencies->get($currency)->code;
        $written = $this->ledger->find(MovementKey::decided($key));

        if ($written instanceof LedgerEntry) {
            return MovementKind::Reset === $written->movement->kind ? new Recorded($written, false) : throw MovementConflict::on($written->movement->key);
        }

        $this->expire($member, $code);
        $balance = $this->balance($member, $code);
        $account = Account::member($member);
        $issuance = Account::issuance(self::RESET_SOURCE);

        return match (true) {
            $balance > 0 => $this->ledger->appendCovered($this->decided($key, MovementKind::Reset, $code, $account, $issuance, $balance), $this->clock->now()),
            $balance < 0 => $this->ledger->append($this->decided($key, MovementKind::Reset, $code, $issuance, $account, -$balance), $this->clock->now()),
            default => null,
        };
    }

    /**
     * Expires the credits due of every member, in every currency with a lifetime: the task a scheduler runs. Returns
     * how many points expired. A member whose expiry fails does not stop the others: every member is seen to, then the
     * first failure is raised again.
     *
     * @throws PointsException
     */
    public function expireAll(): int
    {
        $expired = 0;
        $failure = null;

        foreach ($this->currencies->all() as $currency) {
            if (!$currency->lifetime instanceof DateInterval) {
                continue;
            }

            foreach ($this->ledger->membersCreditedBefore($currency->code, $this->clock->now()->sub($currency->lifetime)) as $account) {
                $member = $account->memberReference();

                if ($member instanceof ResourceReference) {
                    try {
                        $expired += $this->expire($member, $currency->code);
                    } catch (PointsException $exception) {
                        $failure ??= $exception;
                    }
                }
            }
        }

        if ($failure instanceof PointsException) {
            throw $failure;
        }

        return $expired;
    }

    /**
     * Erases the member's points: the movements between the member and the ledger's own accounts are deleted, and the
     * member is replaced by `erased:member` in the transfers with other members and in the payouts of their holds,
     * which keep their points.
     */
    public function erase(ResourceReference $member): Erasure
    {
        return $this->ledger->eraseMember($member);
    }

    private function noticeEnd(DateTimeImmutable $now, DateInterval $within): DateTimeImmutable
    {
        $until = $now->add($within);

        if ($until <= $now) {
            throw InvalidPoints::because('An expiry notice looks ahead: its period is after now.');
        }

        return $until;
    }

    /**
     * Expires the account's lots due in the currency; returns how many points expired, or null when another entry of
     * the account was written meanwhile, to read the lots again.
     */
    private function expireLots(Account $account, Currency $currency): ?int
    {
        $kept = $this->ledger->keptLots($account, $currency->code);
        [$lots, $after] = $this->replay($account, $currency, $kept);

        if ($kept instanceof LotsCheckpoint && !$this->holds($lots, $account, $currency)) {
            // The checkpoint no longer matches the ledger — a movement before it appeared late, or was rewritten.
            $kept = null;
            [$lots, $after] = $this->replay($account, $currency, null);
        }

        if (!$this->holds($lots, $account, $currency)) {
            return null;
        }

        $now = $this->clock->now();
        $expired = 0;

        foreach ($lots->open() as $lot) {
            $expiredAt = $lot->expiredBy($now);

            if ($expiredAt instanceof DateTimeImmutable) {
                $recorded = $this->ledger->appendAfter(new Movement(
                    $this->expiryKey($lot, $after),
                    MovementKind::Expired,
                    $currency->code,
                    $account,
                    Account::expiry(),
                    $lot->remaining,
                    $expiredAt,
                    reverses: $lot->key,
                ), $now, $after);

                if (true !== $recorded?->new) {
                    return null;
                }

                $lots->apply($recorded->entry);
                $after = $recorded->entry->position;
                $expired += $lot->remaining;
            }
        }

        $this->forgetSettled($lots, $currency);

        if ($after > ($kept->position ?? 0)) {
            $this->ledger->keepLots($lots->checkpoint($after));
        }

        return $expired;
    }

    /**
     * The key of the lot's expiry. A hold released after its lot expired puts points back in it, already due: the lot then
     * expires again, under a key made of the position of the account's last entry, which no other expiry of the lot was
     * written after, and of a hash of the credit's key, which may already take all the length a key has.
     */
    private function expiryKey(Lot $lot, int $after): MovementKey
    {
        $key = MovementKey::derived('expire', $lot->key->value);

        return $this->ledger->find($key) instanceof LedgerEntry ? MovementKey::derived('expire-'.$after, hash('xxh128', $lot->key->value)) : $key;
    }

    /**
     * The account's lots in the currency, from the checkpoint or from the start, with the position of the last entry
     * applied.
     *
     * @return array{Lots, int}
     */
    private function replay(Account $account, Currency $currency, ?LotsCheckpoint $kept): array
    {
        $lots = $kept instanceof LotsCheckpoint ? Lots::resume($kept, $currency) : new Lots($account, $currency);
        $after = $kept->position ?? 0;

        do {
            $batch = $this->ledger->statement($account, $currency->code, $after, $this->batchSize);

            foreach ($batch as $entry) {
                $lots->apply($entry);
                $after = $entry->position;
            }
        } while (\count($batch) === $this->batchSize);

        return [$lots, $after];
    }

    /**
     * Whether the lots stand for the account's balance in the ledger: when they do not, an entry was written after
     * they were read, or one they rest on was not there.
     */
    private function holds(Lots $lots, Account $account, Currency $currency): bool
    {
        return $lots->balance() === $this->ledger->balance($account, $currency->code);
    }

    /**
     * Forgets the takings of the holds captured in full, which no release will give back, before the lots are kept.
     */
    private function forgetSettled(Lots $lots, Currency $currency): void
    {
        foreach ($lots->holds() as $heldKey) {
            if (0 === $this->ledger->balance(Account::hold($heldKey), $currency->code)) {
                $lots->forget($heldKey);
            }
        }
    }

    /**
     * Moves what is left of the hold to the account, under a key derived from the hold's; returns the entry already
     * written under that key, or null when nothing is left.
     */
    private function settle(string $holdKey, string $reason, MovementKind $kind, Account $to): ?Recorded
    {
        $held = $this->heldMovement($holdKey);
        $key = MovementKey::derived($reason, $holdKey);
        $settled = $this->ledger->find($key);

        if ($settled instanceof LedgerEntry) {
            return new Recorded($settled, false);
        }

        $left = $this->ledger->balance($held->credit, $held->currency);

        if ($left < 1) {
            return null;
        }

        $now = $this->clock->now();

        return $this->ledger->appendCovered(new Movement($key, $kind, $held->currency, $held->credit, $to, $left, $now, reverses: $held->key), $now);
    }

    private function heldMovement(string $holdKey): Movement
    {
        $held = $this->ledger->find(MovementKey::decided($holdKey))?->movement;

        if (!$held instanceof Movement || MovementKind::Held !== $held->kind) {
            throw UnknownMovement::because(\sprintf('No hold is written under the key "%s".', $holdKey));
        }

        return $held;
    }

    private function decided(string $key, MovementKind $kind, ?string $currency, Account $debit, Account $credit, int $amount): Movement
    {
        return new Movement(MovementKey::decided($key), $kind, $this->currencies->get($currency)->code, $debit, $credit, $amount, $this->clock->now());
    }
}

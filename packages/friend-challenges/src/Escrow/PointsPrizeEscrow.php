<?php

declare(strict_types=1);

namespace Tilttek\FriendChallenges\Escrow;

use Override;
use Tilttek\FriendChallenges\Contract\PrizeEscrow;
use Tilttek\FriendChallenges\Exception\EscrowConflict;
use Tilttek\FriendChallenges\Payout;
use Tilttek\FriendChallenges\PrizeHold;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Exception\UnknownMovement;
use Tilttek\Points\Points;

/**
 * The prizes held in the ledger of `tilttek/points`: a hold is a hold of the ledger under the hold's key, out of the
 * creator's available balance and still in their total; a confirmation pays each payout out of it, under a key derived
 * from the hold's, and releases what the payouts leave to the creator; a cancellation releases it.
 *
 * A hold written before the ledger had holds is a spending under the same key, on the redemption account
 * `friend-challenges`: it is settled as it was, each payout granted from the issuance account `friend-challenges` and
 * the rest granted back, or the spending refunded.
 *
 * The library settles a hold once, as its state machine makes sure: this escrow does not read the ledger to refuse a
 * hold settled twice.
 */
final readonly class PointsPrizeEscrow implements PrizeEscrow
{
    public const string ACCOUNT = 'friend-challenges';

    public function __construct(
        private Points $points,
    ) {
    }

    #[Override]
    public function reserve(PrizeHold $hold): bool
    {
        return $this->points->hold($hold->payer, $hold->amount, $hold->key, $hold->unit)->new;
    }

    #[Override]
    public function confirm(PrizeHold $hold, array $payouts): void
    {
        $paid = array_sum(array_map(static fn (Payout $payout): int => $payout->amount, $payouts));

        if ($paid > $hold->amount) {
            throw EscrowConflict::because(\sprintf('The payouts of the hold "%s" are %d points, over the %d held.', $hold->key, $paid, $hold->amount));
        }

        try {
            $this->points->hold($hold->payer, $hold->amount, $hold->key, $hold->unit);
        } catch (MovementConflict) {
            $this->confirmSpending($hold, $payouts, $paid);

            return;
        }

        foreach ($payouts as $payout) {
            $this->points->payOut($hold->key, $payout->member, $payout->amount, $this->payoutKey($hold, $payout));
        }

        $this->points->release($hold->key);
    }

    #[Override]
    public function cancel(PrizeHold $hold): void
    {
        try {
            $this->points->release($hold->key);
        } catch (UnknownMovement) {
            try {
                $this->points->refund($hold->key);
            } catch (UnknownMovement) {
                // A hold never held has nothing to give back.
            }
        }
    }

    /**
     * Settles a hold written as a spending; spending it again under its key raises the conflict when the key holds
     * anything else.
     *
     * @param list<Payout> $payouts
     */
    private function confirmSpending(PrizeHold $hold, array $payouts, int $paid): void
    {
        $this->points->spend($hold->payer, $hold->amount, $hold->key, self::ACCOUNT, $hold->unit);

        foreach ($payouts as $payout) {
            $this->points->grant($payout->member, $payout->amount, $this->payoutKey($hold, $payout), self::ACCOUNT, $hold->unit);
        }

        if ($paid < $hold->amount) {
            $this->points->grant($hold->payer, $hold->amount - $paid, $hold->key.':remainder', self::ACCOUNT, $hold->unit);
        }
    }

    private function payoutKey(PrizeHold $hold, Payout $payout): string
    {
        return $hold->key.':payout:'.hash('xxh128', $payout->member->toString());
    }
}

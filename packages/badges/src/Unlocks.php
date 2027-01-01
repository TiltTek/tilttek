<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;
use Throwable;
use Tilttek\Badges\Contract\Wallet;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\NotEarned;
use Tilttek\Badges\Exception\UnknownBadge;

/**
 * The badges that open against earned points: by the member's gesture, who spends them, or as soon as the points they
 * earned reach the price, without spending them. Each is awarded by hand, its cause naming the points.
 */
final readonly class Unlocks
{
    public function __construct(
        private Badges $badges,
        private Wallet $wallet,
    ) {
    }

    /**
     * Spends the points and awards the badge; a badge already held costs nothing more, and the award held is returned.
     *
     * A badge that also has a limit is awarded first and withdrawn when it is not paid for: the last place may go
     * meanwhile, and a wallet takes no refund. Stopped in between, it leaves the badge without the spending.
     *
     * @throws UnknownBadge
     * @throws InvalidBadge when the badge has no price opened by a gesture, or is archived
     * @throws LimitReached
     * @throws NotEarned    when the member does not have the points
     */
    public function unlock(ResourceReference $member, string $code): Award
    {
        $badge = $this->badges->awardable($member, $code);

        if (Unlock::Gesture !== $badge->price?->unlock) {
            throw InvalidBadge::because(\sprintf('The badge "%s" is not opened by spending points.', $code));
        }

        if ($this->badges->has($member, $code)) {
            return $this->badges->award($member, $code);
        }

        $cause = \sprintf('points:%d', $badge->price->amount);

        if (null === $badge->limit) {
            $this->pay($member, $code, $badge->price);

            return $this->badges->award($member, $code, $cause);
        }

        $award = $this->badges->award($member, $code, $cause);

        // Given by someone else since the check above: theirs to withdraw, and already held.
        if ($cause !== $award->cause) {
            return $award;
        }

        try {
            $this->pay($member, $code, $badge->price);
        } catch (Throwable $throwable) {
            $this->badges->revoke($member, $code);

            throw $throwable;
        }

        return $award;
    }

    /**
     * Awards every badge opened automatically whose price the points the member earned reach, and that they do not
     * hold; the application calls it after the member earns points.
     *
     * @return list<Award> the awards made
     */
    public function sweep(ResourceReference $member): array
    {
        $awards = [];

        foreach ($this->badges->catalog()->published() as $badge) {
            if (Unlock::Automatic !== $badge->price?->unlock || $this->badges->has($member, $badge->code)) {
                continue;
            }

            if ($this->wallet->earned($member, $badge->price->currency) < $badge->price->amount) {
                continue;
            }

            try {
                $awards[] = $this->badges->award($member, $badge->code, 'points:earned');
            } catch (LimitReached) {
                // The first members took every place: the milestone stays theirs.
            }
        }

        return $awards;
    }

    /**
     * @throws NotEarned
     */
    private function pay(ResourceReference $member, string $code, PointsPrice $price): void
    {
        // One key per badge and member: a retry, or the badge opened again after a withdrawal, spends nothing twice.
        $key = \sprintf('badge:%s:%s', $code, $member->toString());

        if (!$this->wallet->spend($member, $price->amount, $key, 'badge:'.$code, $price->currency)) {
            throw NotEarned::points($code, $member->toString(), $price->amount);
        }
    }
}

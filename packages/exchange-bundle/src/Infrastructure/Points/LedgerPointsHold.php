<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Infrastructure\Points;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Exchange\Reservation\Reservation;
use Tilttek\ExchangeBundle\Application\Contract\PointsHold;
use Tilttek\Points\Exception\UnknownMovement;
use Tilttek\Points\Points;

/**
 * The points of a reservation held in the ledger of `Points`, under the reservation's hold key — the hold `Redemptions`
 * writes, so that either side may settle it —, captured for its reward on confirmation and released otherwise.
 */
final readonly class LedgerPointsHold implements PointsHold
{
    public function __construct(
        private Points $points,
    ) {
    }

    #[Override]
    public function hold(Reservation $reservation): bool
    {
        return $this->points->hold($reservation->member, $reservation->amount, $reservation->holdKey(), $reservation->currency)->new;
    }

    #[Override]
    public function confirm(Reservation $reservation): void
    {
        try {
            $this->points->capture($reservation->holdKey(), $reservation->redemption());
        } catch (UnknownMovement) {
            // Points never held have nothing to capture.
        }
    }

    #[Override]
    public function release(Reservation $reservation): void
    {
        try {
            $this->points->release($reservation->holdKey());
        } catch (UnknownMovement) {
            // Points never held have nothing to give back.
        }
    }

    #[Override]
    public function held(ResourceReference $member, string $currency): int
    {
        return $this->points->held($member, $currency);
    }

    #[Override]
    public function available(ResourceReference $member, string $currency): int
    {
        return $this->points->balance($member, $currency);
    }
}

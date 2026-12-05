<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\LarpEconomy\Event\DonationReceived;
use Tilttek\LarpEconomy\Event\PledgeAccepted;
use Tilttek\LarpEconomy\Exception\DonationRefused;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Points;

/**
 * The items a campaign asks for, collected against character points: the status of a need and the pledges that would
 * fill it, the pledges accepted within what remains, and the points granted once per pledge received, through
 * `Points::grant()` under a key of the need and the pledge. It keeps nothing: the application stores the needs and the
 * pledges it returns.
 */
final readonly class DonationDrive
{
    public const string SOURCE = 'larp-economy.donations';

    public const string KEY_PREFIX = 'larp-economy.donation:';

    public function __construct(
        private Points $points,
        private EventDispatcherInterface $dispatcher,
        private LotMatcher $matcher = new LotMatcher(),
    ) {
    }

    /**
     * The status of the need from its pledges; the suggestion reads the first 200 offered pledges, oldest first.
     *
     * @param list<Pledge> $pledges every pledge of the need
     */
    public function status(Need $need, array $pledges): NeedStatus
    {
        $promised = 0;
        $received = 0;
        $offered = [];

        foreach ($pledges as $pledge) {
            if ($pledge->need !== $need->id) {
                throw InvalidLarpEconomy::because(\sprintf('Pledge "%s" is for need "%s", not "%s".', $pledge->id, $pledge->need, $need->id));
            }

            $promised += $pledge->accepted;

            if (PledgeState::Received === $pledge->state) {
                $received += $pledge->accepted;
            }

            if (PledgeState::Offered === $pledge->state) {
                $offered[] = $pledge;
            }
        }

        $status = new NeedStatus($need, $promised, $received, null);

        if (!$status->isOpen() || [] === $offered) {
            return $status;
        }

        usort($offered, Pledge::olderFirst(...));

        return new NeedStatus($need, $promised, $received, $this->matcher->match($status->remaining, ...\array_slice($offered, 0, LotMatcher::MAX_PLEDGES)));
    }

    /**
     * Accepts the offered pledge for the units given, or for as many as fit in what remains — whole lots unless it is
     * divisible.
     *
     * @param list<Pledge> $pledges every pledge of the need
     *
     * @throws DonationRefused when the need is closed or filled, the pledge is not offered, or the units do not fit
     */
    public function accept(Need $need, array $pledges, Pledge $pledge, ?int $units = null): Pledge
    {
        $status = $this->status($need, $pledges);

        if ($pledge->need !== $need->id) {
            throw InvalidLarpEconomy::because(\sprintf('Pledge "%s" is for need "%s", not "%s".', $pledge->id, $pledge->need, $need->id));
        }

        if (!$status->isOpen()) {
            throw DonationRefused::because(\sprintf('Need "%s" is closed or filled; no pledge is accepted for it.', $need->id));
        }

        $fitting = $pledge->divisible
            ? min($pledge->units(), $status->remaining)
            : min($pledge->lots, intdiv($status->remaining, $pledge->lotSize)) * $pledge->lotSize;
        $units ??= $fitting;

        if ($units > $status->remaining || 0 === $fitting) {
            throw DonationRefused::because(\sprintf('Need "%s" lacks %d units; %d from pledge "%s" do not fit.', $need->id, $status->remaining, 0 === $fitting ? $pledge->lotSize : $units, $pledge->id));
        }

        $accepted = $pledge->accept($units);
        $this->dispatcher->dispatch(new PledgeAccepted($need->id, $pledge->id));

        return $accepted;
    }

    /**
     * Accepts the pledges of the suggestion, which make the rest of the need exactly.
     *
     * @param list<Pledge> $pledges every pledge of the need
     *
     * @return list<Pledge> the pledges accepted
     *
     * @throws DonationRefused when no choice of offered pledges makes the rest exactly
     */
    public function acceptSuggested(Need $need, array $pledges): array
    {
        $suggestion = $this->status($need, $pledges)->suggestion;

        if (!$suggestion instanceof LotMatch) {
            throw DonationRefused::because(\sprintf('No choice of offered pledges makes the rest of need "%s" exactly.', $need->id));
        }

        $accepted = [];

        foreach ($pledges as $pledge) {
            $units = $suggestion->unitsFrom($pledge->id);

            if ($units > 0) {
                $accepted[] = $pledge->accept($units);
                $this->dispatcher->dispatch(new PledgeAccepted($need->id, $pledge->id));
            }
        }

        return $accepted;
    }

    /**
     * Receives the items of the accepted pledge and grants its donor the points of the units, once: a call replayed
     * after an interruption, on the received pledge, grants nothing again.
     *
     * @throws DonationRefused when the pledge is neither accepted nor received, or its key is written for another grant
     */
    public function receive(Need $need, Pledge $pledge): Receipt
    {
        if ($pledge->need !== $need->id) {
            throw InvalidLarpEconomy::because(\sprintf('Pledge "%s" is for need "%s", not "%s".', $pledge->id, $pledge->need, $need->id));
        }

        $received = PledgeState::Received === $pledge->state ? $pledge : $pledge->receive();
        $points = $received->accepted * $need->pointsPerUnit;
        $new = false;

        if ($points > 0) {
            try {
                $new = $this->points->grant($received->donor, $points, self::KEY_PREFIX.$need->id.':'.$pledge->id, self::SOURCE, $need->currency)->new;
            } catch (MovementConflict $conflict) {
                throw DonationRefused::because(\sprintf('The points of pledge "%s" are already granted otherwise.', $pledge->id), $conflict);
            }
        }

        $this->dispatcher->dispatch(new DonationReceived($need->id, $pledge->id, $received->donor->toString()));

        return new Receipt($received, $points, $new);
    }
}

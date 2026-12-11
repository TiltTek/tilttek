<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Unit\Infrastructure\Points;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Exchange\Reservation\InMemoryReservationStore;
use Tilttek\Exchange\Reservation\Redemptions;
use Tilttek\Exchange\Reward\InMemoryCatalog;
use Tilttek\Exchange\Reward\Reward;
use Tilttek\ExchangeBundle\Application\Contract\PointsHold;
use Tilttek\ExchangeBundle\Infrastructure\Points\LedgerPointsHold;
use Tilttek\Points\LedgerEntry;
use Tilttek\Points\MovementKind;

#[CoversClass(LedgerPointsHold::class)]
final class LedgerPointsHoldTest extends PointsHoldTestCase
{
    public function testAHoldIsAHoldOfTheLedgerCapturedForTheReward(): void
    {
        $hold = $this->hold();
        $hold->hold(self::reservation('a', 30));
        self::assertSame(30, $hold->held(self::member(1), 'points'));
        $hold->release(self::reservation('a', 30));
        $hold->hold(self::reservation('b', 20));
        $hold->confirm(self::reservation('b', 20));

        $moves = array_map(static fn (LedgerEntry $entry): array => [$entry->movement->kind, $entry->movement->key->value, $entry->movement->amount], \array_slice($this->points->history(self::member(1), 'points'), 1));
        self::assertSame([[MovementKind::Held, 'exchange:reservation:a', 30], [MovementKind::Released, '#release:exchange:reservation:a', 30], [MovementKind::Held, 'exchange:reservation:b', 20]], $moves);
        self::assertSame([80, 0], [$hold->available(self::member(1), 'points'), $hold->held(self::member(1), 'points')]);
    }

    public function testAReservationOfRedemptionsAndAHoldOfTheSameKeyAreOneHold(): void
    {
        $redemptions = new Redemptions(new InMemoryCatalog(new Reward('seat', 30)), new InMemoryReservationStore(), $this->points, $this->currencies, $this->clock);
        $hold = $this->hold();

        $reservation = $redemptions->reserve(self::member(1), 'seat', 'a');
        self::assertFalse($hold->hold($reservation));
        self::assertSame(70, $hold->available(self::member(1), 'points'));

        $hold->release($reservation);
        self::assertSame(100, $hold->available(self::member(1), 'points'));

        $redemptions->cancel('a');
        self::assertSame(100, $this->points->balance(self::member(1)));
    }

    #[Override]
    protected function hold(): PointsHold
    {
        return new LedgerPointsHold($this->points);
    }
}

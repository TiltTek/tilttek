<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\Exchange\Exception\ExchangeRefused;
use Tilttek\Exchange\Refusal;
use Tilttek\Exchange\Reservation\Reservation;
use Tilttek\Exchange\Reservation\ReservationStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalReservationStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeTables;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ExchangeBundle\Tests\Unit\Infrastructure\ReservationStoreTestCase;

/**
 * The contract of a store of reservations on a real MySQL server.
 */
#[CoversClass(DbalReservationStore::class)]
#[CoversClass(ExchangeTables::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlReservationStoreTest extends ReservationStoreTestCase
{
    use OnMySql;
    use ServerStores;

    #[Override]
    protected function store(): ReservationStore
    {
        return new DbalReservationStore($this->server());
    }

    /**
     * InnoDB's `REPEATABLE READ` fixes the snapshot at the transaction's first read: a reservation another process
     * writes after it, and before the reward's lock is taken, must still count against the stock and the limit.
     */
    public function testAReservationWrittenAfterTheTransactionsFirstReadCountsUnderTheLock(): void
    {
        $other = Server::connect(Server::url(...self::variables()) ?? self::fail('The server is connected in setUp().'));
        $connection = $this->server();
        $store = new DbalReservationStore($connection);
        $connection->beginTransaction();

        try {
            self::assertSame(0, $store->held('seat'));
            self::assertSame(0, $store->held('pin'));
            self::assertTrue(new DbalReservationStore($other)->add(self::reservation('a', 1, 'seat', 1), 1, null));
            self::assertTrue(new DbalReservationStore($other)->add(self::reservation('b', 2, 'pin', 1), null, 1));

            self::assertSame(Refusal::OutOfStock, $this->refused($store, self::reservation('c', 3, 'seat', 1), 1, null));
            self::assertSame(Refusal::MemberLimitReached, $this->refused($store, self::reservation('d', 2, 'pin', 1), null, 1));
        } finally {
            $connection->rollBack();
            $other->close();
        }
    }

    private function refused(DbalReservationStore $store, Reservation $reservation, ?int $stock, ?int $perMember): Refusal
    {
        try {
            $store->add($reservation, $stock, $perMember);
        } catch (ExchangeRefused $exchangeRefused) {
            return $exchangeRefused->refusal;
        }

        self::fail('A refusal was expected.');
    }
}

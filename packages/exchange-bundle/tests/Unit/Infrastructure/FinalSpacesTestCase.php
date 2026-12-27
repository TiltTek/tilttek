<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Exchange\Exception\ExchangeRefused;
use Tilttek\Exchange\Exception\UnknownReward;
use Tilttek\Exchange\ExchangeKey;
use Tilttek\Exchange\Refusal;
use Tilttek\Exchange\Reservation\Reservation;
use Tilttek\Exchange\Reward\Reward;
use Tilttek\Exchange\Trade\Offer;
use Tilttek\Exchange\Transfer\Transfer;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalCatalog;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalOfferStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalReservationStore;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalTransferLog;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testARewardIsReadAndRemovedByItsVeryCode(): void
    {
        $catalog = new DbalCatalog($this->connection);
        $catalog->save(new Reward('mug', 5));
        $catalog->remove('mug ');

        self::assertSame('mug', $catalog->get('mug')->code);

        try {
            $catalog->get('mug ');
            self::fail('No reward has this code.');
        } catch (UnknownReward) {
        }

        $catalog->remove('mug');
        self::assertSame([], $catalog->all());
    }

    public function testTheReservationsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalReservationStore($this->connection);
        $own = new Reservation(ExchangeKey::fromString('r1'), $this->member('ann'), 'mug', 2, 4, 'points', $this->at(), $this->at('2026-11-13'));
        $gift = new Reservation(ExchangeKey::fromString('r2'), $this->member('bo'), 'mug', 1, 2, 'points', $this->at('2026-11-12 21:00'), $this->at('2026-11-13'), recipient: $this->member('ann'));
        self::assertTrue($store->add($own, 10, 3));
        self::assertTrue($store->add($gift, 10, 3));

        self::assertSame(0, $store->held('mug', $this->member('ann ')));
        self::assertSame(0, $store->held('mug '));
        self::assertSame(3, $store->held('mug', $this->member('ann')));
        self::assertTrue($store->add(new Reservation(ExchangeKey::fromString('r3'), $this->member('ann '), 'mug', 3, 6, 'points', $this->at(), $this->at('2026-11-13')), 10, 3));
        self::assertCount(1, $store->ofMember($this->member('ann ')));
        self::assertEquals([$own, $gift], $store->ofMember($this->member('ann')));

        self::assertSame(1, $store->eraseMember($this->member('ann ')));
        self::assertEquals([$own, $gift], $store->ofMember($this->member('ann')));
        self::assertSame(1, $store->eraseMember($this->member('ann')));
        self::assertSame([], $store->ofMember($this->member('ann')));
    }

    public function testTheTransfersOfAMemberAreNeverThoseOfAnother(): void
    {
        $log = new DbalTransferLog($this->connection);
        $given = new Transfer(ExchangeKey::fromString('t1'), $this->member('ann'), $this->member('bo'), 5, 'points', $this->at());
        $received = new Transfer(ExchangeKey::fromString('t2'), $this->member('bo'), $this->member('ann'), 3, 'points', $this->at());
        $log->record($given);
        $log->record($received);

        self::assertSame(0, $log->given($this->member('ann '), 'points', null, null));
        self::assertSame(5, $log->given($this->member('ann'), 'points', null, null));
        self::assertSame([], $log->ofMember($this->member('ann ')));
        self::assertSame(0, $log->eraseMember($this->member('ann ')));
        self::assertEquals([$given, $received], $log->ofMember($this->member('ann')));
        self::assertSame(2, $log->eraseMember($this->member('ann')));
        self::assertSame([], $log->ofMember($this->member('ann')));
    }

    public function testTheOffersOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalOfferStore($this->connection);
        $made = $this->offer('o1', 'ann', 'bo', 'card');
        $received = $this->offer('o2', 'bo', 'ann', 'die');
        self::assertTrue($store->open($made));
        self::assertTrue($store->open($received));

        self::assertSame(0, $store->made($this->member('ann '), null, null));
        self::assertSame(1, $store->made($this->member('ann'), null, null));
        self::assertSame([], $store->ofMember($this->member('ann ')));
        self::assertSame(0, $store->eraseMember($this->member('ann ')));
        self::assertEquals([$made, $received], $store->ofMember($this->member('ann')));
        self::assertSame(2, $store->eraseMember($this->member('ann')));
        self::assertSame([], $store->ofMember($this->member('ann')));
    }

    public function testAnItemWhoseIdentifierDiffersByAFinalSpaceFromOneHeldIsRefused(): void
    {
        $store = new DbalOfferStore($this->connection);
        $held = $this->offer('o1', 'ann', 'bo', 'card');
        $store->open($held);

        self::assertNull($store->holder(ResourceReference::of('item', 'card ')));

        try {
            $store->open($this->offer('o2', 'bo', 'ann', 'card '));
            self::fail('The second item is refused.');
        } catch (ExchangeRefused $exchangeRefused) {
            self::assertSame(Refusal::AlreadyHeld, $exchangeRefused->refusal);
            self::assertStringContainsString('final spaces', $exchangeRefused->getMessage());
        }

        self::assertNull($store->find(ExchangeKey::fromString('o2')));
        self::assertSame('o1', $store->holder(ResourceReference::of('item', 'card'))?->value);
    }

    private function offer(string $key, string $proposer, string $recipient, string $item): Offer
    {
        return new Offer(ExchangeKey::fromString($key), $this->member($proposer), $this->member($recipient), [ResourceReference::of('item', $item)], [], 0, 5, 'points', $this->at(), $this->at('2026-11-13'));
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}

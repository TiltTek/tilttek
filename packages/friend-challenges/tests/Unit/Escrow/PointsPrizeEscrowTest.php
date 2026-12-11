<?php

declare(strict_types=1);

namespace Tilttek\FriendChallenges\Tests\Unit\Escrow;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\MockClock;
use Tilttek\FriendChallenges\Contract\PrizeEscrow;
use Tilttek\FriendChallenges\Escrow\PointsPrizeEscrow;
use Tilttek\FriendChallenges\Payout;
use Tilttek\FriendChallenges\Tests\Unit\Fixture\World;
use Tilttek\Points\Account;
use Tilttek\Points\Currencies;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\LedgerEntry;
use Tilttek\Points\Points;

#[CoversClass(PointsPrizeEscrow::class)]
final class PointsPrizeEscrowTest extends PrizeEscrowTestCase
{
    private Points $points;

    public function testTheMovementsAreWrittenUnderKeysDerivedFromTheHold(): void
    {
        $escrow = $this->escrow();
        $escrow->reserve(self::hold('friend-challenge:c1', 30));
        self::assertSame([70, 30, 100], $this->balances());

        $escrow->confirm(self::hold('friend-challenge:c1', 30), [new Payout(World::bea(), 25)]);
        self::assertSame([75, 0, 75], $this->balances());

        $keys = array_map(static fn (LedgerEntry $entry): string => $entry->movement->key->value, $this->points->history(World::ana(), 'points'));
        $won = $this->points->history(World::bea());

        self::assertSame(['welcome', 'friend-challenge:c1', '#release:friend-challenge:c1'], $keys);
        self::assertCount(1, $won);
        self::assertSame('friend-challenge:c1:payout:'.hash('xxh128', 'member:bea'), $won[0]->movement->key->value);
        self::assertSame(Account::hold('friend-challenge:c1')->toString(), $won[0]->movement->debit->toString());
    }

    public function testAHoldWrittenAsASpendingIsSettledAsItWas(): void
    {
        $escrow = $this->escrow();
        $this->points->spend(World::ana(), 30, 'friend-challenge:c1', PointsPrizeEscrow::ACCOUNT);
        $this->points->spend(World::ana(), 10, 'friend-challenge:c2', PointsPrizeEscrow::ACCOUNT);

        $escrow->confirm(self::hold('friend-challenge:c1', 30), [new Payout(World::bea(), 25)]);
        $escrow->cancel(self::hold('friend-challenge:c2', 10));

        $keys = array_map(static fn (LedgerEntry $entry): string => $entry->movement->key->value, \array_slice($this->points->history(World::ana(), 'points'), 1));
        self::assertSame(['friend-challenge:c1', 'friend-challenge:c2', 'friend-challenge:c1:remainder', '#refund:friend-challenge:c2'], $keys);
        self::assertSame('issuance:friend-challenges', $this->points->history(World::bea())[0]->movement->debit->toString());
        self::assertSame([75, 0, 75], $this->balances());
    }

    public function testAKeyWrittenForAnotherMovementIsAConflict(): void
    {
        $this->points->grant(World::ana(), 1, 'friend-challenge:c1');

        $this->expectException(MovementConflict::class);
        $this->escrow()->confirm(self::hold('friend-challenge:c1', 30), []);
    }

    /**
     * @return array{int, int, int} the creator's available points, held and in total
     */
    private function balances(): array
    {
        return [$this->points->balance(World::ana()), $this->points->held(World::ana()), $this->points->total(World::ana())];
    }

    #[Override]
    protected function setUp(): void
    {
        $this->points = new Points(new InMemoryLedger(), new MockClock('2026-11-14 01:00:00 UTC'), new Currencies(new Currency('points'), new Currency('gems')));
        $this->points->grant(World::ana(), 100, 'welcome');
        $this->points->grant(World::ana(), 7, 'welcome:gems', currency: 'gems');
    }

    #[Override]
    protected function escrow(): PrizeEscrow
    {
        return new PointsPrizeEscrow($this->points);
    }

    #[Override]
    protected function balance(ResourceReference $member, string $unit = 'points'): int
    {
        return $this->points->balance($member, $unit);
    }
}

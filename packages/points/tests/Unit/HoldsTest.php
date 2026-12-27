<?php

declare(strict_types=1);

namespace Tilttek\Points\Tests\Unit;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Points\Account;
use Tilttek\Points\Currencies;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\Exception\UnknownMovement;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\LedgerEntry;
use Tilttek\Points\LotsCheckpoint;
use Tilttek\Points\MovementKind;
use Tilttek\Points\Points;
use Tilttek\Points\Recorded;
use Tilttek\Points\Tests\Unit\Fixture\Clock;

#[CoversClass(Points::class)]
final class HoldsTest extends TestCase
{
    private InMemoryLedger $ledger;

    private Clock $clock;

    private Points $points;

    #[Override]
    protected function setUp(): void
    {
        $this->ledger = new InMemoryLedger();
        $this->clock = new Clock('2026-11-07 12:00:00 UTC');
        $this->points = new Points($this->ledger, $this->clock, new Currencies(new Currency('points'), new Currency('stars', 'P1M')));
    }

    public function testAHoldLeavesTheAvailableBalanceAndStaysInTheTotal(): void
    {
        $this->points->grant($this->member(1), 120, 'welcome:1');
        $held = $this->points->hold($this->member(1), 50, 'challenge:12:prize');

        self::assertTrue($held->new);
        self::assertSame(['challenge:12:prize', 'held', 'points', 'member:member:1', Account::hold('challenge:12:prize')->toString(), 50, null], $this->values($held));
        self::assertSame([70, 50, 120], $this->balances(1));
        self::assertSame(50, $this->points->heldUnder('challenge:12:prize'));
        self::assertFalse($this->points->hold($this->member(1), 50, 'challenge:12:prize')->new);
        self::assertSame([70, 50, 120], $this->balances(1));

        try {
            $this->points->hold($this->member(1), 71, 'challenge:13:prize');
            self::fail('A hold over the available balance was expected to be refused.');
        } catch (InsufficientPoints) {
            self::assertSame([70, 50, 120], $this->balances(1));
        }
    }

    public function testAHoldCapturedForARedemption(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1');
        $this->points->hold($this->member(1), 40, 'reservation:7');

        $captured = $this->points->capture('reservation:7', 'reward:12');
        self::assertInstanceOf(Recorded::class, $captured);
        self::assertTrue($captured->new);
        self::assertSame(['#capture:reservation:7', 'captured', 'points', Account::hold('reservation:7')->toString(), 'redemption:reward:12', 40, 'reservation:7'], $this->values($captured));
        self::assertSame([60, 0, 60], $this->balances(1));
        self::assertSame(0, $this->points->heldUnder('reservation:7'));

        self::assertFalse($this->points->capture('reservation:7', 'reward:12')?->new);
        self::assertNull($this->points->release('reservation:7'));
        self::assertSame([60, 0, 60], $this->balances(1));
    }

    public function testAHoldPaidOutInPartThenReleased(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1');
        $this->points->hold($this->member(1), 50, 'bounty:3');

        $paid = $this->points->payOut('bounty:3', $this->member(2), 20, 'bounty:3:payout:2');
        self::assertSame(['bounty:3:payout:2', 'captured', 'points', Account::hold('bounty:3')->toString(), 'member:member:2', 20, 'bounty:3'], $this->values($paid));
        self::assertFalse($this->points->payOut('bounty:3', $this->member(2), 20, 'bounty:3:payout:2')->new);
        self::assertSame(30, $this->points->heldUnder('bounty:3'));
        self::assertSame([20, 0, 20], $this->balances(2));

        try {
            $this->points->payOut('bounty:3', $this->member(3), 31, 'bounty:3:payout:3');
            self::fail('A payout over what is left of the hold was expected to be refused.');
        } catch (InsufficientPoints) {
            self::assertSame(30, $this->points->heldUnder('bounty:3'));
        }

        $this->points->payOut('bounty:3', $this->member(3), 29, 'bounty:3:payout:3');
        $released = $this->points->release('bounty:3');
        self::assertInstanceOf(Recorded::class, $released);
        self::assertSame(['#release:bounty:3', 'released', 'points', Account::hold('bounty:3')->toString(), 'member:member:1', 1, 'bounty:3'], $this->values($released));
        self::assertSame([51, 0, 51], $this->balances(1));
        self::assertFalse($this->points->release('bounty:3')?->new);
        self::assertNull($this->points->capture('bounty:3', 'reward:1'));
        self::assertSame([51, 0, 51], $this->balances(1));
    }

    public function testAPayeeErasedAfterAPartialPayoutGivesNothingBackToThePayer(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1');
        $this->points->hold($this->member(1), 50, 'bounty:3');
        $this->points->payOut('bounty:3', $this->member(2), 20, 'bounty:3:payout:2');

        $this->points->erase($this->member(2));

        self::assertSame(30, $this->points->heldUnder('bounty:3'));
        self::assertSame(30, $this->points->release('bounty:3')?->entry->movement->amount);
        self::assertSame([80, 0, 80], $this->balances(1));
        self::assertSame([0, 0, 0], $this->balances(2));
    }

    public function testAPayeeErasedAfterAFullPayoutLeavesNothingToRelease(): void
    {
        foreach (['points', 'stars'] as $currency) {
            $this->points->grant($this->member(1), 100, 'welcome:'.$currency, currency: $currency);
            $this->points->hold($this->member(1), 50, 'prize:'.$currency, $currency);
            $this->points->payOut('prize:'.$currency, $this->member(2), 50, 'prize:'.$currency.':winner');
        }

        $this->points->erase($this->member(2));

        foreach (['points', 'stars'] as $currency) {
            self::assertNull($this->points->release('prize:'.$currency));
            self::assertSame(50, $this->points->balance($this->member(1), $currency));
        }
    }

    public function testTheExpiryAfterAPayeeIsErasedTakesOnlyWhatThePayerHasLeft(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1', currency: 'stars');
        $this->points->hold($this->member(1), 50, 'bounty:3', 'stars');
        $this->points->payOut('bounty:3', $this->member(2), 20, 'bounty:3:payout:2');
        $this->points->erase($this->member(2));
        $this->points->release('bounty:3');

        $this->clock->set('2026-12-08 12:00:00 UTC');

        self::assertSame(80, $this->points->expire($this->member(1), 'stars'));
        self::assertSame(0, $this->points->balance($this->member(1), 'stars'));
    }

    public function testOnlyAHoldCanBeSettled(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1');
        $this->points->spend($this->member(1), 10, 'order:1', 'order:1');

        foreach (['nothing', 'order:1'] as $key) {
            foreach ([
                fn (): int => $this->points->heldUnder($key),
                fn (): ?Recorded => $this->points->capture($key, 'reward:1'),
                fn (): ?Recorded => $this->points->release($key),
                fn (): Recorded => $this->points->payOut($key, $this->member(2), 1, 'payout'),
            ] as $settle) {
                try {
                    $settle();
                    self::fail(\sprintf('"%s" was expected to be refused as a hold.', $key));
                } catch (UnknownMovement $unknownMovement) {
                    self::assertSame(\sprintf('No hold is written under the key "%s".', $key), $unknownMovement->getMessage());
                }
            }
        }
    }

    public function testAHoldExpiresTheCreditsDueBeforeItIsChecked(): void
    {
        $this->clock->set('2026-10-01 00:00:00 UTC');
        $this->points->grant($this->member(1), 10, 'old', currency: 'stars');
        $this->clock->set('2026-11-07 12:00:00 UTC');
        $this->points->grant($this->member(1), 5, 'new', currency: 'stars');

        $this->expectException(InsufficientPoints::class);
        $this->points->hold($this->member(1), 6, 'h', 'stars');
    }

    public function testReleasedPointsKeepTheLifetimeOfTheirCredits(): void
    {
        $this->clock->set('2026-11-01 00:00:00 UTC');
        $this->points->grant($this->member(1), 5, 'a', currency: 'stars');
        $this->clock->set('2026-11-10 00:00:00 UTC');
        $this->points->grant($this->member(1), 5, 'b', currency: 'stars');
        $this->clock->set('2026-11-20 00:00:00 UTC');
        $this->points->hold($this->member(1), 8, 'h', 'stars');
        $this->points->payOut('h', $this->member(2), 4, 'h:payout');

        // The expiry keeps the lots with what the hold took, and starts from them at the release.
        self::assertSame(0, $this->points->expire($this->member(1), 'stars'));
        self::assertSame(['h'], array_keys($this->kept(1)->holds ?? []));

        $this->clock->set('2026-12-02 00:00:00 UTC');
        $this->points->release('h');
        self::assertSame([6, 0, 6], $this->balances(1, 'stars'));

        // The four given back went to the newest lot first: three to "b", one to "a", which ended on the first.
        self::assertSame(1, $this->points->expire($this->member(1), 'stars'));
        self::assertSame([5, 0, 5], $this->balances(1, 'stars'));
        self::assertSame([], $this->kept(1)->holds ?? null);
    }

    public function testTheExpiryForgetsTheHoldsCapturedInFull(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->points->hold($this->member(1), 4, 'h', 'stars');
        $this->points->hold($this->member(1), 3, 'g', 'stars');
        $this->points->capture('h', 'reward:1');
        $this->points->payOut('g', $this->member(2), 1, 'g:payout');

        $this->points->grant($this->member(1), 1, 'b', currency: 'stars');
        self::assertSame(0, $this->points->expire($this->member(1), 'stars'));
        self::assertSame(['g'], array_keys($this->kept(1)->holds ?? []));
    }

    public function testPointsReleasedInALotThatExpiredExpireInTheirTurn(): void
    {
        // The second release gives back as many points as had expired, the first one a different number.
        foreach ([[10, 3, 2], [8, 4, 4]] as $case => [$granted, $first, $second]) {
            $member = $case + 1;
            $this->clock->set('2026-11-07 12:00:00 UTC');
            $this->points->grant($this->member($member), $granted, 'a'.$case, currency: 'stars');
            $this->points->hold($this->member($member), $first, 'h'.$case, 'stars');
            $this->points->hold($this->member($member), $second, 'g'.$case, 'stars');
            $this->clock->set('2026-12-08 12:00:00 UTC');

            // The holds of the second case take everything: nothing is left to expire before the first release.
            self::assertSame($granted - $first - $second, $this->points->expire($this->member($member), 'stars'));

            foreach (['h' => $first, 'g' => $second] as $hold => $left) {
                $this->points->release($hold.$case);
                self::assertSame($left, $this->points->expire($this->member($member), 'stars'));
                self::assertSame(0, $this->points->balance($this->member($member), 'stars'));
                self::assertSame(0, $this->points->expire($this->member($member), 'stars'));
            }

            $expired = array_values(array_filter($this->points->history($this->member($member), 'stars'), static fn (LedgerEntry $entry): bool => MovementKind::Expired === $entry->movement->kind));
            self::assertSame('#expire:a'.$case, $expired[0]->movement->key->value);
            self::assertMatchesRegularExpression('/^#expire-\d+:[0-9a-f]{32}$/D', $expired[1]->movement->key->value);
            self::assertSame(['a'.$case], array_values(array_unique(array_map(static fn (LedgerEntry $entry): ?string => $entry->movement->reverses?->value, $expired))));
            self::assertSame(['2026-12-07 12:00:00'], array_values(array_unique(array_map(static fn (LedgerEntry $entry): string => $entry->movement->occurredAt->format('Y-m-d H:i:s'), $expired))));
        }
    }

    public function testPointsReleasedInALotThatExpiredDoNotStopTheSpendings(): void
    {
        $key = str_repeat('k', 392);
        $this->points->grant($this->member(1), 10, $key, currency: 'stars');
        $this->points->hold($this->member(1), 4, 'h', 'stars');

        $this->clock->set('2026-12-08 12:00:00 UTC');
        $this->points->grant($this->member(1), 5, 'b', currency: 'stars');
        self::assertSame(6, $this->points->expire($this->member(1), 'stars'));

        $this->points->release('h');
        self::assertTrue($this->points->spend($this->member(1), 5, 'c', 'reward:1', 'stars')->new);
        self::assertSame([0, 0, 0], $this->balances(1, 'stars'));
    }

    public function testAHoldWithANumericKey(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->points->hold($this->member(1), 4, '123', 'stars');
        $this->points->hold($this->member(1), 3, '124', 'stars');
        $this->points->capture('124', 'reward:1');
        self::assertSame(0, $this->points->expire($this->member(1), 'stars'));
        self::assertSame(['123'], array_map(strval(...), array_keys($this->kept(1)->holds ?? [])));

        $this->points->release('123');
        self::assertSame(0, $this->points->expire($this->member(1), 'stars'));
        self::assertSame([7, 0, 7], $this->balances(1, 'stars'));
    }

    /**
     * @return array{int, int, int} the available balance, the points held and the total
     */
    private function balances(int $member, ?string $currency = null): array
    {
        return [$this->points->balance($this->member($member), $currency), $this->points->held($this->member($member), $currency), $this->points->total($this->member($member), $currency)];
    }

    private function kept(int $member): ?LotsCheckpoint
    {
        return $this->ledger->keptLots(Account::member($this->member($member)), 'stars');
    }

    private function member(int $id): ResourceReference
    {
        return ResourceReference::of('member', (string) $id);
    }

    /**
     * @return list<mixed>
     */
    private function values(Recorded $recorded): array
    {
        $movement = $recorded->entry->movement;

        return [$movement->key->value, $movement->kind->value, $movement->currency, $movement->debit->toString(), $movement->credit->toString(), $movement->amount, $movement->reverses?->value];
    }
}

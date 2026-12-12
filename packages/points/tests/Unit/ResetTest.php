<?php

declare(strict_types=1);

namespace Tilttek\Points\Tests\Unit;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Points\Currencies;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\MovementKey;
use Tilttek\Points\MovementKind;
use Tilttek\Points\Points;
use Tilttek\Points\Recorded;
use Tilttek\Points\Tests\Unit\Fixture\Clock;

#[CoversClass(Points::class)]
final class ResetTest extends TestCase
{
    private InMemoryLedger $ledger;

    private Clock $clock;

    private Points $points;

    #[Override]
    protected function setUp(): void
    {
        $this->ledger = new InMemoryLedger();
        $this->clock = new Clock('2026-01-01 00:00:00 UTC');
        $this->points = new Points($this->ledger, $this->clock, new Currencies(new Currency('points'), new Currency('stars', 'P30D')));
    }

    public function testAResetTakesWhatIsLeftBackAndKeepsTheHistoryAndTheHolds(): void
    {
        $this->points->grant($this->member(1), 100, 'welcome:1');
        $this->points->hold($this->member(1), 30, 'challenge:1');
        $this->points->grant($this->member(1), 5, 'bonus:1', currency: 'stars');

        $this->clock->set('2026-01-02 00:00:00 UTC');

        $reset = $this->points->reset($this->member(1), 'reset:1');
        self::assertInstanceOf(Recorded::class, $reset);
        self::assertTrue($reset->new);
        self::assertSame(['reset:1', 'reset', 'points', 'member:member:1', 'issuance:reset', 70, '2026-01-02 00:00:00'], $this->values($reset));
        self::assertSame([0, 30, 5], [$this->points->balance($this->member(1)), $this->points->held($this->member(1)), $this->points->balance($this->member(1), 'stars')]);
        self::assertCount(4, $this->points->history($this->member(1)));

        self::assertFalse($this->points->reset($this->member(1), 'reset:1')?->new);
        self::assertNull($this->points->reset($this->member(1), 'reset:2'));
        self::assertSame(30, $this->points->release('challenge:1')?->entry->movement->amount);
        self::assertSame(30, $this->points->balance($this->member(1)));
    }

    public function testAResetClearsADebt(): void
    {
        $this->points->revoke($this->member(1), 12, 'fix:1');

        self::assertSame(['reset:1', 'reset', 'points', 'issuance:reset', 'member:member:1', 12, '2026-01-01 00:00:00'], $this->values($this->points->reset($this->member(1), 'reset:1')));
        self::assertSame(0, $this->points->balance($this->member(1)));
    }

    public function testTheCreditsDueExpireBeforeTheReset(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->clock->set('2026-01-20 00:00:00 UTC');
        $this->points->grant($this->member(1), 20, 'b', currency: 'stars');
        $this->clock->set('2026-02-05 00:00:00 UTC');

        self::assertSame(20, $this->points->reset($this->member(1), 'reset:1', 'stars')?->entry->movement->amount);
        self::assertSame(MovementKind::Expired, $this->ledger->find(MovementKey::fromString('#expire:a'))?->movement->kind);
        self::assertSame(0, $this->points->balance($this->member(1), 'stars'));
    }

    public function testTheKeyOfAnotherMovement(): void
    {
        $this->points->grant($this->member(1), 10, 'welcome:1');

        $this->expectExceptionObject(MovementConflict::on(MovementKey::fromString('welcome:1')));
        $this->points->reset($this->member(1), 'welcome:1');
    }

    private function member(int $id): ResourceReference
    {
        return ResourceReference::of('member', (string) $id);
    }

    /**
     * @return list<int|string|null>
     */
    private function values(?Recorded $recorded): array
    {
        $movement = $recorded?->entry->movement;

        return [$movement?->key->value, $movement?->kind->value, $movement?->currency, $movement?->debit->toString(), $movement?->credit->toString(), $movement?->amount, $movement?->occurredAt->format('Y-m-d H:i:s')];
    }
}

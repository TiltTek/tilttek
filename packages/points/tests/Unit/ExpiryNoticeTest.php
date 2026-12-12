<?php

declare(strict_types=1);

namespace Tilttek\Points\Tests\Unit;

use DateInterval;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Points\Account;
use Tilttek\Points\Currencies;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\ExpiryNotice;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\Lot;
use Tilttek\Points\LotsCheckpoint;
use Tilttek\Points\MovementKey;
use Tilttek\Points\Points;
use Tilttek\Points\Tests\Unit\Fixture\Clock;
use Tilttek\Points\Tests\Unit\Fixture\ReadCountingLedger;

#[CoversClass(ExpiryNotice::class)]
#[CoversClass(Points::class)]
final class ExpiryNoticeTest extends TestCase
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

    public function testTheCreditsThatExpireWithinThePeriod(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->clock->set('2026-01-05 00:00:00 UTC');
        $this->points->grant($this->member(1), 20, 'b', currency: 'stars');
        $this->clock->set('2026-01-20 00:00:00 UTC');
        $this->points->grant($this->member(1), 40, 'c', currency: 'stars');
        $this->points->spend($this->member(1), 15, 'order:1', 'reward:1', 'stars');

        $this->clock->set('2026-01-28 00:00:00 UTC');
        $notice = $this->points->expiring($this->member(1), new DateInterval('P7D'), 'stars');

        self::assertInstanceOf(ExpiryNotice::class, $notice);
        self::assertTrue($notice->member->equals($this->member(1)));
        self::assertSame('stars', $notice->currency);
        self::assertSame([['b', 15, '2026-02-04']], $this->lots($notice));
        self::assertSame(15, $notice->amount());
        self::assertSame('2026-02-04', $notice->firstExpiresAt->format('Y-m-d'));

        self::assertSame([['b', 15, '2026-02-04']], $this->lots($this->points->expiring($this->member(1), new DateInterval('P7D'), 'stars')));
        self::assertSame([['b', 15, '2026-02-04'], ['c', 40, '2026-02-19']], $this->lots($this->points->expiring($this->member(1), new DateInterval('P22D'), 'stars')));
        self::assertNull($this->points->expiring($this->member(1), new DateInterval('P6D'), 'stars'));
    }

    public function testTheCreditsAlreadyDueAreLeftToTheExpiry(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->clock->set('2026-01-31 00:00:00 UTC');

        self::assertNull($this->points->expiring($this->member(1), new DateInterval('P1Y'), 'stars'));
        $this->points->grant($this->member(1), 20, 'b', currency: 'stars');
        self::assertSame([['b', 20, '2026-03-02']], $this->lots($this->points->expiring($this->member(1), new DateInterval('P1Y'), 'stars')));

        $this->clock->set('2026-01-30 23:59:59 UTC');
        self::assertSame([['a', 10, '2026-01-31']], $this->lots($this->points->expiring($this->member(1), new DateInterval('PT1S'), 'stars')));
    }

    public function testNothingExpiresInACurrencyWithoutALifetime(): void
    {
        $this->points->grant($this->member(1), 10, 'a');
        $reads = new ReadCountingLedger($this->ledger);

        self::assertNull(new Points($reads, $this->clock, new Currencies(new Currency('points')))->expiring($this->member(1), new DateInterval('P99Y')));
        self::assertSame(0, $reads->statements);
    }

    public function testThePeriodLooksAhead(): void
    {
        $this->expectExceptionObject(InvalidPoints::because('An expiry notice looks ahead: its period is after now.'));
        $this->points->expiring($this->member(1), new DateInterval('PT0S'));
    }

    public function testTheNoticesOfEveryMember(): void
    {
        $points = new Points($this->ledger, $this->clock, new Currencies(new Currency('points'), new Currency('stars', 'P30D'), new Currency('crowns', 'P10D')));
        $points->grant($this->member(1), 10, 'a', currency: 'stars');
        $points->grant($this->member(2), 20, 'b', currency: 'crowns');
        $points->grant($this->member(3), 30, 'c');
        $points->grant($this->member(4), 40, 'd', currency: 'stars');
        $points->spend($this->member(4), 40, 'order:4', 'reward:1', 'stars');

        $this->clock->set('2026-01-02 00:00:00 UTC');
        $points->grant($this->member(5), 50, 'e', currency: 'stars');

        $this->clock->set('2026-01-25 00:00:00 UTC');
        $notices = $points->expiryNotices(new DateInterval('P6D'));

        self::assertSame([['member:1', 'stars', 10, '2026-01-31']], array_map(static fn (ExpiryNotice $notice): array => [$notice->member->toString(), $notice->currency, $notice->amount(), $notice->firstExpiresAt->format('Y-m-d')], $notices));
        self::assertSame([['member:1', 'stars', 10], ['member:5', 'stars', 50]], array_map(static fn (ExpiryNotice $notice): array => [$notice->member->toString(), $notice->currency, $notice->amount()], $points->expiryNotices(new DateInterval('P7D'))));

        $this->expectExceptionObject(InvalidPoints::because('An expiry notice looks ahead: its period is after now.'));
        $points->expiryNotices(new DateInterval('PT0S'));
    }

    public function testLotsKeptThatNoLongerMatchTheLedgerAreReadAgainFromTheStart(): void
    {
        $this->points->grant($this->member(1), 10, 'a', currency: 'stars');
        $this->points->grant($this->member(1), 20, 'b', currency: 'stars');
        // A checkpoint that misses the first credit, as when a movement before it appears late.
        $this->ledger->keepLots(new LotsCheckpoint(Account::member($this->member(1)), 'stars', 2, [new Lot(MovementKey::fromString('b'), new DateTimeImmutable('2026-01-01 00:00:00 UTC'), 20, null)]));

        self::assertSame(30, $this->points->expiring($this->member(1), new DateInterval('P30D'), 'stars')?->amount());
    }

    public function testANoticeTellsOfCreditsWithPointsLeftAndAnEnd(): void
    {
        $at = new DateTimeImmutable('2026-02-01 00:00:00 UTC');
        $notice = new ExpiryNotice($this->member(1), 'stars', [new Lot(MovementKey::fromString('a'), $at, 1, $at->modify('+1 day')), new Lot(MovementKey::fromString('b'), $at, 2, $at->modify('+2 days'))]);
        self::assertSame('2026-02-02', $notice->firstExpiresAt->format('Y-m-d'));
        self::assertSame(3, $notice->amount());

        foreach ([[new Lot(MovementKey::fromString('a'), $at, 1, null)], [new Lot(MovementKey::fromString('a'), $at, 0, $at)]] as $lots) {
            try {
                new ExpiryNotice($this->member(1), 'stars', $lots);
                self::fail('A credit without points left or without an end was expected to be refused.');
            } catch (InvalidPoints $invalid) {
                self::assertSame('An expiry notice tells of credits with points left and an end; "a" is not one.', $invalid->getMessage());
            }
        }

        $this->expectExceptionObject(InvalidPoints::because('An expiry notice tells of one credit at least.'));
        new ExpiryNotice($this->member(1), 'stars', []);
    }

    private function member(int $id): ResourceReference
    {
        return ResourceReference::of('member', (string) $id);
    }

    /**
     * @return list<array{string, int, string}>
     */
    private function lots(?ExpiryNotice $notice): array
    {
        return array_map(static fn (Lot $lot): array => [$lot->key->value, $lot->remaining, $lot->expiresAt?->format('Y-m-d') ?? ''], $notice->lots ?? []);
    }
}

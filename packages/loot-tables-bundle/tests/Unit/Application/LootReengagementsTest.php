<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Application;

use DateTimeImmutable;
use LogicException;
use Phil\CommerceBundle\Application\Payments;
use Phil\CommerceBundle\Application\Refunds;
use Phil\CommerceBundle\Domain\Adjustment\AdjustmentType;
use Phil\CommerceBundle\Domain\Model\Order;
use Phil\CommerceBundle\Domain\Model\Payment;
use Phil\CommerceBundle\Domain\Refund\RefundState;
use Phil\CommerceBundle\Domain\ValueObject\Adjustment;
use Phil\Money\Currency;
use Phil\Money\Money;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTablesBundle\Application\LootReengagements;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\ReengagementAnswer;
use Tilttek\LootTablesBundle\Infrastructure\Memory\InMemoryLootDrawRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\CopyingRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Ledger;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Orders;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

#[CoversClass(LootReengagements::class)]
final class LootReengagementsTest extends TestCase
{
    public function testTheDrawsAwaitingAnAnswer(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(3);
        $this->committed($draws, $order, 1);
        $second = $this->offered($draws, $order, 2);
        $third = $this->offered($draws, $order, 3);
        $this->offered($draws, $this->order(1, '1043'), 1);
        $third->accept(new DateTimeImmutable());
        $draws->save($third);

        self::assertSame([$second], $this->reengagements($draws, $order)->awaiting('1042'));
        self::assertSame([], $this->reengagements($draws, $order)->awaiting('1044'));
    }

    public function testAnAcceptedCommitmentIsSaved(): void
    {
        $draws = new CopyingRepository();
        $order = $this->order(1);
        $draw = $this->offered($draws, $order, 1);

        $accepted = $this->reengagements($draws, $order, Clock::at('2026-11-09 12:00:00'))->accept($draw->id());

        self::assertSame(ReengagementAnswer::Accepted, $accepted->answer());
        self::assertSame(ReengagementAnswer::Accepted, $draws->get($draw->id())?->answer());
        self::assertSame('2026-11-09 12:00:00', $draws->get($draw->id())->answeredAt()?->format('Y-m-d H:i:s'));
    }

    public function testAnUnknownDrawIsRefused(): void
    {
        $this->expectExceptionObject(LootDrawRefused::unknownDraw('0123456789abcdef0123456789abcdef'));

        $this->reengagements(new InMemoryLootDrawRepository(), $this->order(1))->accept('0123456789abcdef0123456789abcdef');
    }

    public function testARefusedCommitmentGrantsTheRefundOfTheUnitAndIsSaved(): void
    {
        $draws = new CopyingRepository();
        $order = $this->order(3, adjusted: true);
        $draw = $this->offered($draws, $order, 1);
        $payment = $this->paid($order, $order->total());
        $ledger = new Ledger($payment);

        $refund = $this->reengagements($draws, $order, Clock::at('2026-11-09 12:00:00'), $ledger)->refuse($draw->id(), 'customer:7');

        // 3 × 25.00 + 1.30 of tax on the line, split in three: 25.44 for the first unit, the cent left over.
        self::assertTrue(Money::of(2_544, Currency::of('CAD'))->equals($refund->amount));
        self::assertSame($payment->id, $refund->paymentId);
        self::assertSame('1042', $refund->orderNumber);
        self::assertSame('customer:7', $refund->grantedBy);
        self::assertSame(\sprintf('The box of the draw %s changed before it was drawn, and the buyer refused its new commitment.', $draw->id()), $refund->reason);
        self::assertSame('2026-11-09 12:00:00', $refund->grantedAt->format('Y-m-d H:i:s'));
        self::assertSame(RefundState::Granted, $refund->state());
        self::assertSame([$refund], $ledger->refunds());
        $refused = $draws->get($draw->id());
        self::assertTrue($refused?->isRefused());
        self::assertSame(LootDraw::REFUSED, $refused->drawn());
        self::assertSame('2026-11-09 12:00:00', $refused->answeredAt()?->format('Y-m-d H:i:s'));
    }

    public function testTheShareOfAUnitIsThatOfItsLine(): void
    {
        $order = $this->order(3, adjusted: true);
        $line = Shop::line($order, 'shirt');

        self::assertSame(['25.44', '25.43', '25.43'], array_map(static fn (int $unit): string => LootReengagements::share($order, $line, $unit)->toDecimal(), [1, 2, 3]));
        self::assertSame('25.00', LootReengagements::share($this->order(1), Shop::line($this->order(1), 'shirt'), 1)->toDecimal());
    }

    public function testTheRefundComesFromACompletedPaymentWithTheShareLeft(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(1);
        $draw = $this->offered($draws, $order, 1);
        $short = $this->paid($order, Money::of(2_499, Currency::of('CAD')));
        $pending = Payment::declareOffline($order, 'cash', Money::of(2_500, Currency::of('CAD')), new DateTimeImmutable());
        $enough = $this->paid($order, Money::of(2_500, Currency::of('CAD')));

        $refund = $this->reengagements($draws, $order, ledger: new Ledger($short, $pending, $enough))->refuse($draw->id(), 'customer:7');

        self::assertSame($enough->id, $refund->paymentId);
    }

    public function testWithoutAPaymentToRefundFromTheDrawStaysOffered(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(1);
        $draw = $this->offered($draws, $order, 1);

        try {
            $this->reengagements($draws, $order, ledger: new Ledger($this->paid($order, Money::of(2_499, Currency::of('CAD')))))->refuse($draw->id(), 'customer:7');
            self::fail('A refusal was recorded without a refund.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::notRefundable('1042', '25.00 CAD'), $lootDrawRefused);
        }

        self::assertTrue($draw->awaitsAnswer());
    }

    public function testOnlyAnOfferAwaitingAnAnswerIsRefused(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(1);
        $draw = $this->committed($draws, $order, 1);

        $this->expectExceptionObject(LootDrawRefused::noOffer($draw->id()));

        // Refused before the missing refunds are even looked for.
        new LootReengagements($draws, new Orders($order), Clock::at())->refuse($draw->id(), 'customer:7');
    }

    public function testRefusingNeedsTheRefundsOfTheCommerceCore(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(1);
        $draw = $this->offered($draws, $order, 1);
        $ledger = new Ledger();

        foreach ([new LootReengagements($draws, new Orders($order), Clock::at()), new LootReengagements($draws, new Orders($order), Clock::at(), $this->refunds($ledger)), new LootReengagements($draws, new Orders($order), Clock::at(), payments: $ledger)] as $reengagements) {
            try {
                $reengagements->refuse($draw->id(), 'customer:7');
                self::fail('A refusal was recorded without the refunds of the commerce core.');
            } catch (LogicException $logicException) {
                self::assertStringContainsString('needs the refunds and the payments of phil/commerce-bundle', $logicException->getMessage());
            }
        }

        self::assertTrue($draw->awaitsAnswer());
    }

    public function testTheOrderAndTheLineOfTheDrawMustStillExist(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = $this->order(1);
        $gone = $this->offered($draws, $order, 1);
        $draws->save($this->offer(LootDraw::commit('1042', 'product:mug', 'loot', 1, 'loot-box:starter', PendingDraw::restore(str_repeat('01', 32)), Shop::catalog()->box('starter'), null, new DateTimeImmutable())));
        $ledger = new Ledger($this->paid($order, $order->total()));

        try {
            new LootReengagements($draws, new Orders(), Clock::at(), $this->refunds($ledger), $ledger)->refuse($gone->id(), 'customer:7');
            self::fail('A draw of an order gone was refunded.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::unknownLine('1042', $gone->line()), $lootDrawRefused);
        }

        $this->expectExceptionObject(LootDrawRefused::unknownLine('1042', 'product:mug'));

        $this->reengagements($draws, $order, ledger: $ledger)->refuse(LootDraw::idOf('1042', 'product:mug', 'loot', 1), 'customer:7');
    }

    private function reengagements(InMemoryLootDrawRepository|CopyingRepository $draws, Order $order, ?MockClock $clock = null, Ledger $ledger = new Ledger()): LootReengagements
    {
        return new LootReengagements($draws, new Orders($order), $clock ?? Clock::at(), $this->refunds($ledger), $ledger);
    }

    private function refunds(Ledger $ledger): Refunds
    {
        return new Refunds($ledger, $ledger, new Payments([], $ledger));
    }

    /**
     * A placed order of a loot shirt; adjusted, its line carries 1.30 of tax added, 0.50 of tax included and the order
     * 5.00 of delivery, so that only the first counts in a unit's share.
     */
    private function order(int $quantity, string $number = '1042', bool $adjusted = false): Order
    {
        $order = Order::open($number, Currency::of('CAD'));
        $line = $order->add(Shop::sellable('shirt'), $quantity, Money::of(2_500, Currency::of('CAD')));

        if ($adjusted) {
            $order->replaceAdjustments(AdjustmentType::Tax, [
                Adjustment::of(AdjustmentType::Tax, 'GST', Money::of(130, Currency::of('CAD')), $line->reference),
                Adjustment::of(AdjustmentType::Tax, 'Included', Money::of(50, Currency::of('CAD')), $line->reference, neutral: true),
            ]);
            $order->replaceAdjustments(AdjustmentType::Shipping, [Adjustment::of(AdjustmentType::Shipping, 'Delivery', Money::of(500, Currency::of('CAD')))]);
        }

        $order->place(new DateTimeImmutable('2026-11-08 10:00:00'));

        return $order;
    }

    private function paid(Order $order, Money $amount): Payment
    {
        $payment = Payment::declareOffline($order, 'cash', $amount, new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->confirmReceived();

        return $payment;
    }

    private function committed(InMemoryLootDrawRepository|CopyingRepository $draws, Order $order, int $unit): LootDraw
    {
        $draw = LootDraw::commit($order->number, Shop::line($order, 'shirt')->reference->value(), 'loot', $unit, 'loot-box:starter', PendingDraw::restore(str_repeat(\sprintf('%02x', $unit), 32)), Shop::catalog()->box('starter'), null, new DateTimeImmutable());
        $draws->save($draw);

        return $draw;
    }

    private function offered(InMemoryLootDrawRepository|CopyingRepository $draws, Order $order, int $unit): LootDraw
    {
        $draw = $this->offer($this->committed($draws, $order, $unit));
        $draws->save($draw);

        return $draw;
    }

    private function offer(LootDraw $draw): LootDraw
    {
        $draw->offer(PendingDraw::restore(str_repeat('fe', 32)), Shop::catalog()->box('starter'), new DateTimeImmutable());

        return $draw;
    }
}

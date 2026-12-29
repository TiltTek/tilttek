<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Application;

use LogicException;
use Phil\CommerceBundle\Application\Refunds;
use Phil\CommerceBundle\Domain\Model\Order;
use Phil\CommerceBundle\Domain\Model\Payment;
use Phil\CommerceBundle\Domain\Model\Refund;
use Phil\CommerceBundle\Domain\Payment\PaymentState;
use Phil\CommerceBundle\Domain\Repository\OrderRepository;
use Phil\CommerceBundle\Domain\Repository\PaymentRepository;
use Phil\CommerceBundle\Domain\ValueObject\OrderLine;
use Phil\CommerceBundle\Domain\ValueObject\SellableReference;
use Phil\Money\Money;
use Psr\Clock\ClockInterface;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\Repository\LootDrawRepository;

/**
 * The buyer's answer to a new commitment, offered by `LootOptionDrawer` when the box of a draw changed between the
 * order and the payment: accepted, the unit is drawn under it the next time the commerce core draws the order;
 * refused, the unit is never drawn and its share of the order is refunded.
 *
 * The page that calls it decides who may answer for the order. Nothing is committed here: the application commits its
 * unit of work, the refund granted with the refusal. Of two answers given at once, only the first one saved counts.
 */
final readonly class LootReengagements
{
    public function __construct(
        private LootDrawRepository $draws,
        private OrderRepository $orders,
        private ClockInterface $clock,
        private ?Refunds $refunds = null,
        private ?PaymentRepository $payments = null,
    ) {
    }

    /**
     * @return list<LootDraw> the draws of the order whose new commitment awaits the buyer's answer
     */
    public function awaiting(string $orderNumber): array
    {
        return array_values(array_filter($this->draws->ofOrder($orderNumber), static fn (LootDraw $draw): bool => $draw->awaitsAnswer()));
    }

    /**
     * @throws LootDrawRefused when there is no such draw, no new commitment of it awaits an answer, or another answer was
     *                         saved meanwhile
     */
    public function accept(string $id): LootDraw
    {
        $draw = $this->draw($id);
        $draw->accept($this->clock->now());

        $this->draws->save($draw);

        return $draw;
    }

    /**
     * Refuses the new commitment and grants the refund of the unit's share of its line, from a completed payment of the
     * order that has it left. No money leaves here: once this is committed, the application calls
     * `SingleStepRefunds::finish()` when `Refunds::isSingleStep()` is true, and executes the refund later otherwise.
     *
     * @param string $refusedBy who refused, as the refund records who granted it
     *
     * @throws LootDrawRefused when there is no such draw, no new commitment of it awaits an answer, its order or its line
     *                         is gone, no completed payment has the share left to refund, or another answer was
     *                         saved meanwhile: the transaction is then rolled back, the refund with it
     * @throws LogicException  without the refunds of `phil/commerce-bundle`, which need DoctrineBundle
     */
    public function refuse(string $id, string $refusedBy): Refund
    {
        $draw = $this->draw($id);

        if (!$draw->awaitsAnswer()) {
            throw LootDrawRefused::noOffer($id);
        }

        if (!$this->refunds instanceof Refunds || !$this->payments instanceof PaymentRepository) {
            throw new LogicException('Refusing a new commitment refunds the unit: it needs the refunds and the payments of phil/commerce-bundle, which it registers with DoctrineBundle.');
        }

        $order = $this->orders->find($draw->orderNumber());
        $line = $order?->line(SellableReference::fromValue($draw->line()));

        if (!$order instanceof Order || !$line instanceof OrderLine) {
            throw LootDrawRefused::unknownLine($draw->orderNumber(), $draw->line());
        }

        $amount = self::share($order, $line, $draw->unit());
        $at = $this->clock->now();
        $refund = $this->refunds->grant($this->payment($this->payments, $order, $amount), $amount, \sprintf('The box of the draw %s changed before it was drawn, and the buyer refused its new commitment.', $id), $refusedBy, $at);
        $draw->refuse($at);
        $this->draws->save($draw);

        return $refund;
    }

    /**
     * What one unit of a line paid: the line's subtotal and its own adjustments — options, promotions, taxes added —,
     * split between its units, the earliest taking the cents left over. Charges on the whole order, such as delivery
     * or a tip, are not shared.
     */
    public static function share(Order $order, OrderLine $line, int $unit): Money
    {
        $total = $line->subtotal();

        foreach ($order->lineAdjustments($line->reference) as $adjustment) {
            // A neutral adjustment, such as a tax the prices include, is already in the subtotal.
            if (!$adjustment->neutral) {
                $total = $total->add($adjustment->amount);
            }
        }

        return $total->split($line->quantity)[$unit - 1];
    }

    private function draw(string $id): LootDraw
    {
        return $this->draws->get($id) ?? throw LootDrawRefused::unknownDraw($id);
    }

    private function payment(PaymentRepository $payments, Order $order, Money $amount): Payment
    {
        foreach ($payments->forOrder($order->number) as $payment) {
            if (PaymentState::Completed === $payment->state() && !$amount->isGreaterThan($payment->refundable())) {
                return $payment;
            }
        }

        throw LootDrawRefused::notRefundable($order->number, $amount->toDecimal().' '.$amount->currency->code);
    }
}

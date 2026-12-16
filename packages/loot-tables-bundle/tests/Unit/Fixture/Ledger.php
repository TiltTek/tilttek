<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Fixture;

use Override;
use Phil\CommerceBundle\Domain\Contract\RefundRepository;
use Phil\CommerceBundle\Domain\Model\Payment;
use Phil\CommerceBundle\Domain\Model\Refund;
use Phil\CommerceBundle\Domain\Repository\PaymentRepository;

/**
 * The payments and the refunds of the tests, in memory.
 */
final class Ledger implements PaymentRepository, RefundRepository
{
    /** @var list<Payment> */
    private array $payments = [];

    /** @var list<Refund> */
    private array $refunds = [];

    public function __construct(Payment ...$payments)
    {
        foreach ($payments as $payment) {
            $this->add($payment);
        }
    }

    #[Override]
    public function find(string $id): ?Payment
    {
        foreach ($this->payments as $payment) {
            if ($payment->id === $id) {
                return $payment;
            }
        }

        return null;
    }

    #[Override]
    public function findByExternalReference(string $method, string $externalReference): ?Payment
    {
        foreach ($this->payments as $payment) {
            if ($payment->method === $method && $payment->externalReference() === $externalReference) {
                return $payment;
            }
        }

        return null;
    }

    #[Override]
    public function forOrder(string $orderNumber): array
    {
        return array_values(array_filter($this->payments, static fn (Payment $payment): bool => $payment->orderNumber === $orderNumber));
    }

    #[Override]
    public function add(Payment $payment): void
    {
        $this->payments[] = $payment;
    }

    #[Override]
    public function findRefund(string $id): ?Refund
    {
        foreach ($this->refunds as $refund) {
            if ($refund->id === $id) {
                return $refund;
            }
        }

        return null;
    }

    #[Override]
    public function refundsOf(string $paymentId): array
    {
        return array_values(array_filter($this->refunds, static fn (Refund $refund): bool => $refund->paymentId === $paymentId));
    }

    #[Override]
    public function addRefund(Refund $refund): void
    {
        $this->refunds[] = $refund;
    }

    /**
     * @return list<Refund>
     */
    public function refunds(): array
    {
        return $this->refunds;
    }
}

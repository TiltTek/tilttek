<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Integration;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\CommerceBundle\Application\Payments;
use Phil\CommerceBundle\Application\Refunds;
use Phil\CommerceBundle\Domain\Model\Order;
use Phil\CommerceBundle\Domain\Model\Payment;
use Phil\CommerceBundle\Domain\Model\Refund;
use Phil\CommerceBundle\Infrastructure\Doctrine\DoctrinePaymentLock;
use Phil\CommerceBundle\Infrastructure\Doctrine\DoctrinePaymentRepository;
use Phil\CommerceBundle\Infrastructure\Doctrine\DoctrineRefundRepository;
use Phil\Money\Currency;
use Phil\Money\Money;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTablesBundle\Application\LootReengagements;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\ReengagementAnswer;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Orders;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

/**
 * Two answers to the same new commitment on a real server read from the environment, each from its own connection: both
 * read the draw while it awaits its answer, and only the first one counts.
 */
abstract class ServerAnswerRaceTestCase extends TestCase
{
    /** @var list<EntityManager> */
    private array $entityManagers = [];

    private Order $order;

    private string $drawId;

    /**
     * The variable of the server's URL.
     */
    abstract protected function variable(): string;

    #[Override]
    protected function setUp(): void
    {
        $entityManager = $this->entityManager();
        $tool = new SchemaTool($entityManager);
        $classes = array_map($entityManager->getClassMetadata(...), [LootDraw::class, Payment::class, Refund::class]);
        $tool->dropSchema($classes);
        $tool->createSchema($classes);

        $this->order = Order::open('1042', Currency::of('CAD'));
        $line = $this->order->add(Shop::sellable('shirt'), 3, Money::of(2_500, Currency::of('CAD')));
        $this->order->place(new DateTimeImmutable('2026-11-08 10:00:00'));
        $payment = Payment::declareOffline($this->order, 'cash', $this->order->total(), new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->confirmReceived();

        $entityManager->persist($payment);

        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', $line->reference->value(), 'loot', 1, 'loot-box:starter', PendingDraw::restore(str_repeat('ef', 32)), $box, null, new DateTimeImmutable());
        $draw->offer(PendingDraw::restore(str_repeat('fe', 32)), $box, new DateTimeImmutable());
        new DoctrineLootDrawRepository($entityManager)->save($draw);
        $this->drawId = $draw->id();
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->entityManagers as $entityManager) {
            $entityManager->getConnection()->close();
        }

        $this->entityManagers = [];
    }

    public function testTwoRefusalsGrantOneRefund(): void
    {
        $refuse = fn (LootReengagements $reengagements): Refund => $reengagements->refuse($this->drawId, 'customer:7');

        $this->answerBothHavingRead($refuse, $refuse);

        self::assertCount(1, $this->refunds());
        self::assertSame(ReengagementAnswer::Refused, $this->answer());
    }

    public function testAUnitAcceptedMeanwhileIsNotRefunded(): void
    {
        $this->answerBothHavingRead(
            fn (LootReengagements $reengagements): LootDraw => $reengagements->accept($this->drawId),
            fn (LootReengagements $reengagements): Refund => $reengagements->refuse($this->drawId, 'customer:7'),
        );

        self::assertSame([], $this->refunds());
        self::assertSame(ReengagementAnswer::Accepted, $this->answer());
    }

    public function testAUnitRefusedMeanwhileIsNotAccepted(): void
    {
        $this->answerBothHavingRead(
            fn (LootReengagements $reengagements): Refund => $reengagements->refuse($this->drawId, 'customer:7'),
            fn (LootReengagements $reengagements): LootDraw => $reengagements->accept($this->drawId),
        );

        self::assertCount(1, $this->refunds());
        self::assertSame(ReengagementAnswer::Refused, $this->answer());
    }

    /**
     * @param Closure(LootReengagements): object $first
     * @param Closure(LootReengagements): object $second
     */
    private function answerBothHavingRead(Closure $first, Closure $second): void
    {
        $late = $this->entityManager();
        $caught = null;

        try {
            $late->wrapInTransaction(function () use ($late, $first, $second): void {
                self::assertTrue(new DoctrineLootDrawRepository($late)->get($this->drawId)?->awaitsAnswer());

                $early = $this->entityManager();
                $early->wrapInTransaction(fn (): object => $first($this->reengagements($early)));

                $second($this->reengagements($late));
            });
        } catch (LootDrawRefused $lootDrawRefused) {
            $caught = $lootDrawRefused;
        }

        self::assertSame(LootDrawRefused::changedMeanwhile($this->drawId)->getMessage(), $caught?->getMessage());
    }

    private function reengagements(EntityManager $entityManager): LootReengagements
    {
        $payments = new DoctrinePaymentRepository($entityManager);
        $refunds = new Refunds(new DoctrineRefundRepository($entityManager), $payments, new Payments([], $payments), lock: new DoctrinePaymentLock($entityManager));

        return new LootReengagements(new DoctrineLootDrawRepository($entityManager), new Orders($this->order), Clock::at(), $refunds, $payments);
    }

    /**
     * @return list<Refund>
     */
    private function refunds(): array
    {
        return $this->entityManager()->getRepository(Refund::class)->findAll();
    }

    private function answer(): ?ReengagementAnswer
    {
        return new DoctrineLootDrawRepository($this->entityManager())->get($this->drawId)?->answer();
    }

    private function entityManager(): EntityManager
    {
        $url = getenv($this->variable());

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped(\sprintf('Set %s to run this test against a real server.', $this->variable()));
        }

        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2).'/src/Domain/Model'], true);
        $config->enableNativeLazyObjects(true);

        return $this->entityManagers[] = new EntityManager(DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url)), $config);
    }
}

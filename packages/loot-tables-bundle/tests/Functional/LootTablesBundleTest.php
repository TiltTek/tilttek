<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\CommerceBundle\Application\OptionDraws;
use Phil\CommerceBundle\Application\OrderLifecycle;
use Phil\CommerceBundle\Domain\Model\Order;
use Phil\CommerceBundle\Domain\Model\Payment;
use Phil\CommerceBundle\Domain\Model\Refund;
use Phil\CommerceBundle\Domain\Payment\PaymentEvent;
use Phil\CommerceBundle\Domain\Repository\OrderRepository;
use Phil\CommerceBundle\Domain\Repository\PaymentRepository;
use Phil\CommerceBundle\Domain\ValueObject\LineConfiguration;
use Phil\CommerceBundle\Domain\ValueObject\OptionValue;
use Phil\CommerceBundle\Domain\ValueObject\OrderPayments;
use Phil\CommerceBundle\Domain\ValueObject\PaymentNotification;
use Phil\Money\Currency;
use Phil\Money\Money;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Tilttek\LootTables\Code\DrawText;
use Tilttek\LootTablesBundle\Application\LootCommitments;
use Tilttek\LootTablesBundle\Application\LootPrint;
use Tilttek\LootTablesBundle\Application\LootReengagements;
use Tilttek\LootTablesBundle\Application\LootResults;
use Tilttek\LootTablesBundle\Application\PhysicalDice;
use Tilttek\LootTablesBundle\Application\SecureSeeds;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\Repository\LootDrawRepository;
use Tilttek\LootTablesBundle\Infrastructure\Form\PhysicalDiceType;
use Tilttek\LootTablesBundle\Infrastructure\Pdf\LootSheetPdf;
use Tilttek\LootTablesBundle\Tests\Functional\App\TestKernel;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;
use Twig\Environment;

/**
 * The bundle in an application with the commerce core: the draws committed when the workflow places the order, shown
 * to the buyer, revealed by the core once the order is paid, kept in Doctrine, verified and rolled again from their
 * seed; physical dice entered at a register through the form; the production sheet.
 */
#[CoversNothing]
final class LootTablesBundleTest extends KernelTestCase
{
    /**
     * @param array<mixed> $options
     */
    #[Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel('test', true);
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        if (null === TestKernel::kit()) {
            self::markTestSkipped("The PHIL UX kit is not installed: the buyer's draws have no recipes to draw with.");
        }

        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testTheWorkflowCommitsThePlacedOrderAndTheCoreDrawsItOncePaid(): void
    {
        $order = Order::open('1042', Currency::of('CAD'));
        $order->add(Shop::sellable('shirt'), 2, Money::of(2_500, Currency::of('CAD')));
        $order->add(Shop::sellable('epitaph'), 1, Money::of(2_500, Currency::of('CAD')), LineConfiguration::of(['epitaph' => OptionValue::toDraw()]));
        self::assertSame([], $this->service(LootDrawRepository::class)->ofOrder('1042'));

        $this->service(OrderLifecycle::class)->place($order, new DateTimeImmutable('2026-11-08 10:00:00'));
        self::assertCount(3, $this->service(LootResults::class)->ofOrder('1042'));

        $payment = Payment::create($order, 'card', $order->total(), new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->apply(PaymentNotification::of('evt_1', 'pi', PaymentEvent::Captured));
        self::assertSame(2, $this->service(OptionDraws::class)->draw($order, OrderPayments::of($order, [$payment])));

        $results = $this->service(LootResults::class);
        $draws = $results->ofOrder('1042');
        self::assertCount(3, $draws);
        $shirt = Shop::line($order, 'shirt');
        $loot = $shirt->configuration->value('loot');
        self::assertNotNull($loot);
        self::assertCount(2, $loot->draws);

        foreach ($draws as $draw) {
            self::assertTrue($results->verify($draw));
            $result = $results->result($draw);
            self::assertNotNull($result);
            self::assertSame($result->faces(), $results->replay($draw)?->faces());

            if ('loot-text' === $draw->drawer()) {
                self::assertSame(Shop::line($order, 'epitaph')->configuration->value('epitaph')?->draws, [$draw->drawn()]);
            } else {
                self::assertSame($loot->draws[$draw->unit() - 1], DrawText::write($result));
            }
        }
    }

    public function testPhysicalDiceAtARegister(): void
    {
        $order = Shop::order(['shirt' => 1], '1043');
        $reference = Shop::line($order, 'shirt')->reference;
        $this->service(PhysicalDice::class)->enter($order, $reference, 'loot', ['53']);

        self::assertSame(['5-3: Glass ring, Crown'], $order->line($reference)?->configuration->value('loot')?->draws);
        $draws = $this->service(LootResults::class)->ofOrder('1043');
        self::assertCount(1, $draws);
        self::assertSame('53', $this->service(LootResults::class)->shopCode($draws[0]));
    }

    public function testTheBuyerSeesTheCommitmentsWithoutJavaScriptThenTheSeedRevealed(): void
    {
        $order = Shop::order(['shirt' => 1], '1044');
        $this->service(OrderRepository::class)->add($order);
        $this->service(LootCommitments::class)->commit($order);
        $twig = $this->service(Environment::class);
        $template = $twig->createTemplate('{{ component("TilttekLootTables:Commitments", {order: "1044", id: "loot"}) }}');

        $html = $template->render();

        [$draw] = $this->service(LootResults::class)->ofOrder('1044');
        self::assertStringNotContainsString('data-controller', $html);
        self::assertStringNotContainsString('<input', $html);
        self::assertStringContainsString('<section id="loot" class="tilttek-loot-commitments" aria-labelledby="loot-title">', $html);
        self::assertStringContainsString('<h2 id="loot-title">Vos tirages</h2>', $html);
        self::assertMatchesRegularExpression('{<li data-slot="card" data-size="sm" class="isCard isSmall tilttek-loot-commitments__draw" data-draw="'.$draw->id().'">}', $html);
        self::assertMatchesRegularExpression('{<h3 data-slot="card-title" class="isCardTitle">\s*Shirt, Loot, unité 1\s*</h3>}', $html);
        self::assertMatchesRegularExpression('{<span data-slot="badge" data-variant="secondary" class="isBadge isSecondary tilttek-loot-commitments__state">\s*Scellé jusqu’au paiement\s*</span>}', $html);
        self::assertStringContainsString('<dt>Engagement</dt>', $html);
        $commitment = $draw->boxCommitment();
        $shown = '<code class="tilttek-loot-commitments__commitment">'.$commitment.'</code>';
        self::assertStringContainsString($shown, $html);
        self::assertStringNotContainsString('Graine révélée', $html);

        $payment = Payment::create($order, 'card', $order->total(), new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->apply(PaymentNotification::of('evt_2', 'pi', PaymentEvent::Captured));
        $this->service(OptionDraws::class)->draw($order, OrderPayments::of($order, [$payment]));
        $revealed = $template->render();
        [$draw] = $this->service(LootResults::class)->ofOrder('1044');

        self::assertMatchesRegularExpression('{data-variant="default" class="isBadge tilttek-loot-commitments__state">\s*Conforme à son engagement\s*</span>}', $revealed);
        self::assertStringContainsString($shown, $revealed);
        self::assertSame($commitment, $draw->proof()['box_commitment'] ?? null);
        self::assertStringContainsString('<dt>Graine révélée</dt>', $revealed);
        self::assertStringContainsString('<code class="tilttek-loot-commitments__seed">'.$draw->revealedSeed().'</code>', $revealed);
        self::assertStringContainsString('<dt>Code de la boutique</dt>', $revealed);
        self::assertStringContainsString('<li>Rings : ', $revealed);
    }

    public function testTheBuyerIsShownANewCommitmentAndRefusingItRefundsTheUnit(): void
    {
        $order = Shop::order(['shirt' => 1], '1048');
        $orders = $this->service(OrderRepository::class);
        $orders->add($order);
        [$draw] = $this->service(LootCommitments::class)->commit($order);
        // A box changed since the order was placed, as LootOptionDrawer finds it at the draw.
        $draw->offer(new SecureSeeds()->open(), Shop::catalog()->box('giant'), new DateTimeImmutable('2026-11-09 09:00:00'));
        $this->service(LootDrawRepository::class)->save($draw);
        $template = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:Commitments", {order: "1048"}) }}');

        $html = $template->render();

        self::assertStringContainsString('<dt>Nouvel engagement, à la boîte telle qu’elle est maintenant</dt>', $html);
        self::assertStringContainsString('<code class="tilttek-loot-commitments__offered">'.$draw->offeredCommitment().'</code>', $html);
        self::assertStringContainsString('<code class="tilttek-loot-commitments__commitment">'.$draw->firstCommitment().'</code>', $html);
        self::assertMatchesRegularExpression('{data-variant="destructive" class="isBadge isDanger tilttek-loot-commitments__state">\s*La boîte a changé avant le tirage}', $html);
        self::assertSame([$draw->id()], array_map(static fn (LootDraw $awaiting): string => $awaiting->id(), $this->service(LootReengagements::class)->awaiting('1048')));

        $payment = Payment::create($order, 'card', $order->total(), new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->apply(PaymentNotification::of('evt_4', 'pi', PaymentEvent::Captured));
        $this->service(PaymentRepository::class)->add($payment);
        $entityManager = $this->service(EntityManagerInterface::class);
        $entityManager->flush();

        try {
            $this->service(OptionDraws::class)->draw($order, OrderPayments::of($order, [$payment]));
            self::fail('A draw awaiting the answer of the buyer was drawn.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::awaitsAnswer($draw->id()), $lootDrawRefused);
        }

        $refund = $entityManager->wrapInTransaction(fn (): Refund => $this->service(LootReengagements::class)->refuse($draw->id(), 'customer:7'));
        self::assertSame($payment->id, $refund->paymentId);
        self::assertSame('25.00', $refund->amount->toDecimal());

        self::assertSame(1, $this->service(OptionDraws::class)->draw($order, OrderPayments::of($order, [$payment])));
        self::assertSame([LootDraw::REFUSED], Shop::line($order, 'shirt')->configuration->value('loot')?->draws);
        self::assertMatchesRegularExpression('{data-variant="outline" class="isBadge isOutline tilttek-loot-commitments__state">\s*Nouvel engagement refusé : remboursé, jamais tiré\s*</span>}', $template->render());
    }

    public function testAnAcceptedCommitmentIsShownInPlaceOfTheFirst(): void
    {
        $order = Shop::order(['shirt' => 1], '1049');
        $this->service(OrderRepository::class)->add($order);
        [$draw] = $this->service(LootCommitments::class)->commit($order);
        $draw->offer(new SecureSeeds()->open(), Shop::catalog()->box('giant'), new DateTimeImmutable('2026-11-09 09:00:00'));
        $this->service(LootDrawRepository::class)->save($draw);
        $first = $draw->firstCommitment();

        $accepted = $this->service(LootReengagements::class)->accept($draw->id());
        $html = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:Commitments", {order: "1049"}) }}')->render();

        self::assertSame([], $this->service(LootReengagements::class)->awaiting('1049'));
        self::assertStringContainsString('<code class="tilttek-loot-commitments__commitment">'.$accepted->offeredCommitment().'</code>', $html);
        self::assertStringContainsString('<dt>Engagement montré au moment de la commande</dt>', $html);
        self::assertStringContainsString('<code class="tilttek-loot-commitments__first">'.$first.'</code>', $html);
        self::assertStringNotContainsString('tilttek-loot-commitments__offered', $html);
    }

    public function testTheCommandRollsARevealedDrawAgain(): void
    {
        $order = Shop::order(['shirt' => 1], '1047');
        [$draw] = $this->service(LootCommitments::class)->commit($order);
        $payment = Payment::create($order, 'card', $order->total(), new DateTimeImmutable('2026-11-08 10:05:00'));
        $payment->apply(PaymentNotification::of('evt_3', 'pi', PaymentEvent::Captured));
        $this->service(OptionDraws::class)->draw($order, OrderPayments::of($order, [$payment]));
        $kernel = self::$kernel;
        self::assertInstanceOf(KernelInterface::class, $kernel);
        $tester = new CommandTester(new Application($kernel)->find('tilttek:loot-tables:replay'));

        self::assertSame(0, $tester->execute(['draw' => $draw->id()]));
        self::assertStringContainsString('[OK]', $tester->getDisplay());
    }

    public function testTheBuyerSeesTheOddsBeforeBuyingWithTheSourceOfEachTable(): void
    {
        $html = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:Odds", {box: "starter", boxes: 2, id: "odds"}) }}')->render();

        self::assertStringNotContainsString('data-controller', $html);
        self::assertStringContainsString('<section id="odds" class="tilttek-loot-odds" aria-labelledby="odds-title">', $html);
        self::assertStringContainsString('<h2 id="odds-title">Chances de Starter box</h2>', $html);
        self::assertStringContainsString('avant d’acheter 2 boîte(s)', $html);
        self::assertMatchesRegularExpression('{<li data-slot="card" data-size="sm" class="isCard isSmall tilttek-loot-odds__table" data-table="rings">}', $html);
        self::assertMatchesRegularExpression('{<h3 data-slot="card-title" class="isCardTitle">\s*Hats\s*</h3>}', $html);
        self::assertStringContainsString('<p class="tilttek-loot-odds__provenance">Source et licence non indiquées pour cette table.</p>', $html);
        self::assertStringContainsString('<dt>Licence</dt>', $html);
        self::assertStringContainsString('<dd>CC-BY-4.0</dd>', $html);
        self::assertStringContainsString('<dd><a href="https://example.com/hats?a=1&amp;b=2" rel="external noopener noreferrer">Hats of the Realm by Ada</a> (version 2)</dd>', $html);
        self::assertStringContainsString('<caption>Objets de la table, lancée avec un d6</caption>', $html);
        self::assertStringContainsString('<tr><th scope="row">Copper ring</th><td>1 sur 6</td><td>16,7 %</td></tr>', $html);
        self::assertStringContainsString('Lancée 2 fois pour cet achat : 16,7 % de chance que le même objet revienne.', $html);
        self::assertStringContainsString('Chance qu’au moins une table donne deux fois le même objet : 30,6 %.', $html);
    }

    public function testTheOddsOfABoxNotSoldHereSaySo(): void
    {
        $html = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:Odds", {box: "mystery"}) }}')->render();

        self::assertStringContainsString('<h2 id="tilttek-loot-odds-title">Chances</h2>', $html);
        self::assertStringContainsString('<p class="tilttek-loot-odds__empty">Cette boîte n’est pas vendue ici.</p>', $html);
    }

    public function testAnOrderWithoutDrawsSaysSo(): void
    {
        $html = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:Commitments", {order: "404"}) }}')->render();

        self::assertStringContainsString('<section id="tilttek-loot-commitments" class="tilttek-loot-commitments" aria-labelledby="tilttek-loot-commitments-title">', $html);

        self::assertStringContainsString('Cette commande n’a rien à tirer.', $html);
    }

    public function testTheRegisterEntersTheDiceThroughTheForm(): void
    {
        $order = Shop::order(['shirt' => 2], '1045');
        $reference = Shop::line($order, 'shirt')->reference;
        $physicalDice = $this->service(PhysicalDice::class);
        $form = $this->formFactory()->create(PhysicalDiceType::class, null, $physicalDice->toEnter($order, $reference, 'loot'));

        $component = $this->service(Environment::class)->createTemplate('{{ component("TilttekLootTables:PhysicalDice", {form: form}) }}');
        $html = $component->render(['form' => $form->createView()]);
        self::assertStringContainsString('<div class="tilttek-loot-physical-dice">', $html);
        self::assertStringContainsString('<legend>Dés de Starter box</legend>', $html);
        self::assertStringContainsString('<label for="physical_dice_unit_1" class="required">Unité 1</label>', $html);
        self::assertStringContainsString('Un caractère par dé, 2 dés, dans cet ordre : Rings, Hats.', $html);
        self::assertStringContainsString('pattern="[123456]{2}"', $html);
        self::assertStringContainsString('<button type="submit">Saisir les dés</button>', $html);

        $form->submit(['unit_1' => '17', 'unit_2' => '25']);
        self::assertFalse($form->isValid());
        self::assertStringContainsString('« 17 » n’est pas un jet des dés de cette boîte : un caractère par dé, 2 dés.', $component->render(['form' => $form->createView()]));

        $form = $this->formFactory()->create(PhysicalDiceType::class, null, $physicalDice->toEnter($order, $reference, 'loot'));
        $form->submit(['unit_1' => '36', 'unit_2' => '25']);
        self::assertTrue($form->isValid());
        $physicalDice->enter($order, $reference, 'loot', PhysicalDiceType::codes($form));

        self::assertSame(['3-6: Gold ring, Bare head', '2-5: Silver ring, Pot'], $order->line($reference)?->configuration->value('loot')?->draws);
    }

    public function testTheProductionSheetReadsTheResults(): void
    {
        $order = Shop::order(['shirt' => 1], '1046');
        $this->service(PhysicalDice::class)->enter($order, Shop::line($order, 'shirt')->reference, 'loot', ['53']);

        $pdf = $this->service(LootSheetPdf::class)->render('1046');

        self::assertStringStartsWith('%PDF-', $pdf);
        $printed = $this->service(LootPrint::class)->compose('1046');
        self::assertCount(1, $printed);
        self::assertSame('53', $printed[0]->shopCode);
        self::assertSame(['/loot/crown.png'], $printed[0]->images());
    }

    private function formFactory(): FormFactoryInterface
    {
        $factory = self::getContainer()->get('test.form_factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);

        return $factory;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}

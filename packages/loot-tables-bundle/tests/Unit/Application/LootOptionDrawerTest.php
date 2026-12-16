<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Application;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LootTables\Code\DrawText;
use Tilttek\LootTables\Draw\DrawSource;
use Tilttek\LootTables\Draw\LootDrawer;
use Tilttek\LootTables\Reading\CatalogReader;
use Tilttek\LootTablesBundle\Application\Drawers;
use Tilttek\LootTablesBundle\Application\LootCommitments;
use Tilttek\LootTablesBundle\Application\LootOptionDrawer;
use Tilttek\LootTablesBundle\Application\LootResults;
use Tilttek\LootTablesBundle\Application\SecureSeeds;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Infrastructure\Memory\InMemoryLootDrawRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\CopyingRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

#[CoversClass(LootOptionDrawer::class)]
final class LootOptionDrawerTest extends TestCase
{
    public function testItDrawsTheBoxesAndTheTextsDrawnHere(): void
    {
        $drawer = $this->drawer(new InMemoryLootDrawRepository());

        self::assertTrue($drawer->supports('loot-box:starter'));
        self::assertTrue($drawer->supports('loot-text'));
        self::assertFalse($drawer->supports('loot-box:unknown'));
        self::assertFalse($drawer->supports('mystery'));
    }

    public function testEachUnitIsRevealedFromItsCommitmentOnce(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 2]);
        $line = Shop::line($order, 'shirt');
        $this->commitments($draws)->commit($order);
        $drawer = $this->drawer($draws, Clock::at('2026-11-08 11:00:00'));

        $first = $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);
        $draw = $draws->get(LootDraw::idOf('1042', $line->reference->value(), 'loot', 1));
        self::assertInstanceOf(LootDraw::class, $draw);
        $box = Shop::catalog()->box('starter');
        $result = $draw->result($box);
        self::assertNotNull($result);
        self::assertSame(DrawText::write($result), $first);
        self::assertSame(DrawSource::Verifiable, $result->source);
        self::assertSame('2026-11-08 11:00:00', $draw->revealedAt()?->format('Y-m-d H:i:s'));
        self::assertTrue(new LootDrawer()->verify($box, (array) $draw->proof()));
        self::assertSame($draw->commitment(), $draw->proof()['commitment'] ?? null);

        self::assertSame($first, $this->drawer($draws, Clock::at('2026-11-09'))->draw('loot-box:starter', $order, $line, 'loot', 1));
        self::assertSame('2026-11-08 11:00:00', $draw->revealedAt()->format('Y-m-d H:i:s'));
        self::assertMatchesRegularExpression('/^[1-6]-[1-6]: .+ ring, /', $drawer->draw('loot-box:starter', $order, $line, 'loot', 2));
    }

    public function testTheCommitmentShownBeforeThePaymentIsTheOneTheDrawProves(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        $box = Shop::catalog()->box('starter');
        [$committed] = $this->commitments($draws)->commit($order);
        $shown = $committed->shownCommitment();

        self::assertSame($committed->pending()->commitmentTo($box), $shown);

        $this->drawer($draws)->draw('loot-box:starter', $order, Shop::line($order, 'shirt'), 'loot', 1);
        $drawn = $draws->get($committed->id());

        self::assertInstanceOf(LootDraw::class, $drawn);
        self::assertTrue($drawn->isRevealed());
        self::assertSame($shown, $drawn->shownCommitment());
        self::assertSame($shown, $drawn->proof()['box_commitment'] ?? null);
        self::assertTrue(new LootResults(Shop::drawers(), $draws, new LootDrawer())->verify($drawn));
    }

    public function testABoxChangedBetweenTheCommitmentAndTheDrawIsOfferedAgainNotDrawn(): void
    {
        $draws = new CopyingRepository();
        $order = Shop::order(['shirt' => 1]);
        [$committed] = new LootCommitments(Shop::drawers(), Shop::lineOptions(), $draws, new SecureSeeds(), Clock::at())->commit($order);
        $changed = $this->changedDrawers();
        $drawer = new LootOptionDrawer($changed, $this->commitments(new InMemoryLootDrawRepository()), $draws, new LootDrawer(), Clock::at('2026-11-09 09:00:00'));

        try {
            $drawer->draw('loot-box:starter', $order, Shop::line($order, 'shirt'), 'loot', 1);
            self::fail('A box changed since its commitment was shown was drawn.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::boxChanged($committed->id()), $lootDrawRefused);
        }

        $offered = $draws->get($committed->id());
        self::assertInstanceOf(LootDraw::class, $offered);
        self::assertFalse($offered->isRevealed());
        self::assertTrue($offered->awaitsAnswer());
        self::assertSame('2026-11-09 09:00:00', $offered->offeredAt()?->format('Y-m-d H:i:s'));
        self::assertSame($committed->shownCommitment(), $offered->shownCommitment());
        self::assertNotNull($offered->offeredCommitment());
        $offered->accept(new DateTimeImmutable());
        self::assertNotSame($committed->pending()->seed->hex(), $offered->pending()->seed->hex());
        self::assertTrue($offered->isBoundTo($changed->boxOf('loot-box:starter', null)));
    }

    public function testWhileTheBuyerHasNotAnsweredTheDrawIsRefusedAndTheOfferKept(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');
        [$committed] = $this->commitments($draws)->commit($order);
        $drawer = new LootOptionDrawer($this->changedDrawers(), $this->commitments($draws), $draws, new LootDrawer(), Clock::at());

        try {
            $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);
        } catch (LootDrawRefused) {
        }

        $offered = $committed->offeredCommitment();
        self::assertNotNull($offered);

        try {
            $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);
            self::fail('A draw awaiting the answer of the buyer was drawn.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::awaitsAnswer($committed->id()), $lootDrawRefused);
        }

        self::assertSame($offered, $committed->offeredCommitment());
    }

    public function testAnAcceptedCommitmentIsDrawnFromTheBoxAsItStands(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');
        [$committed] = $this->commitments($draws)->commit($order);
        $changed = $this->changedDrawers();
        $drawer = new LootOptionDrawer($changed, $this->commitments($draws), $draws, new LootDrawer(), Clock::at());

        try {
            $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);
        } catch (LootDrawRefused) {
        }

        $committed->accept(new DateTimeImmutable());
        $drawn = $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);

        self::assertTrue($committed->isRevealed());
        self::assertSame($drawn, $committed->drawn());
        self::assertSame($committed->offeredCommitment(), $committed->proof()['box_commitment'] ?? null);
        self::assertTrue(new LootResults($changed, $draws, new LootDrawer())->verify($committed));
        self::assertFalse(new LootResults(Shop::drawers(), $draws, new LootDrawer())->verify($committed));
    }

    public function testARefusedCommitmentKeepsTheRefundOnTheLine(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');
        [$committed] = $this->commitments($draws)->commit($order);
        $drawer = new LootOptionDrawer($this->changedDrawers(), $this->commitments($draws), $draws, new LootDrawer(), Clock::at());

        try {
            $drawer->draw('loot-box:starter', $order, $line, 'loot', 1);
        } catch (LootDrawRefused) {
        }

        $committed->refuse(new DateTimeImmutable());

        self::assertSame(LootDraw::REFUSED, $drawer->draw('loot-box:starter', $order, $line, 'loot', 1));
        self::assertFalse($committed->isRevealed());
    }

    public function testTheRevealIsSaved(): void
    {
        $draws = new CopyingRepository();
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');
        $commitments = new LootCommitments(Shop::drawers(), Shop::lineOptions(), $draws, new SecureSeeds(), Clock::at());

        $commitments->commit($order);

        $drawn = new LootOptionDrawer(Shop::drawers(), new LootCommitments(Shop::drawers(), Shop::lineOptions(), $draws, new SecureSeeds(), Clock::at()), $draws, new LootDrawer(), Clock::at())->draw('loot-box:starter', $order, $line, 'loot', 1);

        self::assertSame($drawn, $draws->get(LootDraw::idOf('1042', $line->reference->value(), 'loot', 1))?->drawn());
    }

    public function testATextIsDrawnAmongTheEntriesCommitted(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['epitaph' => 1]);
        $this->commitments($draws)->commit($order);

        self::assertContains($this->drawer($draws)->draw('loot-text', $order, Shop::line($order, 'epitaph'), 'epitaph', 1), Shop::EPITAPHS);
    }

    public function testAUnitNeverCommittedIsRefused(): void
    {
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');

        $this->expectExceptionObject(LootDrawRefused::notCommitted('1042', $line->reference->value(), 'loot', 1));

        $this->drawer(new InMemoryLootDrawRepository())->draw('loot-box:starter', $order, $line, 'loot', 1);
    }

    public function testWithoutACommitmentRequiredAUnitIsCommittedAndRevealedAtOnce(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        $line = Shop::line($order, 'shirt');
        $drawn = new LootOptionDrawer(Shop::drawers(), $this->commitments($draws), $draws, new LootDrawer(), Clock::at(), false)->draw('loot-box:starter', $order, $line, 'loot', 1);
        $draw = $draws->get(LootDraw::idOf('1042', $line->reference->value(), 'loot', 1));

        self::assertInstanceOf(LootDraw::class, $draw);
        self::assertSame($draw->drawn(), $drawn);
        self::assertNotNull($draw->commitment());
        self::assertTrue($draw->isRevealed());
        self::assertSame($draw->id(), $draw->proof()['client_seed'] ?? null);
    }

    public function testTheSeedAloneRollsTheDrawWithItsIdentifierAsClientSeed(): void
    {
        $draws = new InMemoryLootDrawRepository();
        $order = Shop::order(['shirt' => 1]);
        [$draw] = $this->commitments($draws)->commit($order);
        $drawn = $this->drawer($draws)->draw('loot-box:starter', $order, Shop::line($order, 'shirt'), 'loot', 1);

        self::assertSame($draw->id(), $draw->proof()['client_seed'] ?? null);
        self::assertSame($draw->revealedSeed(), $draw->proof()['seed'] ?? null);
        $again = new LootDrawer()->reveal(Shop::catalog()->box('starter'), $draw->pending(), $draw->id());
        self::assertSame(DrawText::write($again->result), $drawn);
    }

    private function changedDrawers(): Drawers
    {
        $catalogue = Shop::CATALOGUE;
        $catalogue['tables']['hats']['entries'][2]['name'] = 'Paper crown';

        return new Drawers(new CatalogReader()->read($catalogue));
    }

    private function commitments(InMemoryLootDrawRepository $draws): LootCommitments
    {
        return new LootCommitments(Shop::drawers(), Shop::lineOptions(), $draws, new SecureSeeds(), Clock::at());
    }

    private function drawer(InMemoryLootDrawRepository $draws, ?MockClock $clock = null): LootOptionDrawer
    {
        return new LootOptionDrawer(Shop::drawers(), $this->commitments($draws), $draws, new LootDrawer(), $clock ?? Clock::at());
    }
}

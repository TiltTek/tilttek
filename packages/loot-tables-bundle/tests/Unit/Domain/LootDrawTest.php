<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Domain;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\LootTables\Draw\DrawSource;
use Tilttek\LootTables\Draw\LootDrawer;
use Tilttek\LootTables\Draw\LootResult;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\Reading\CatalogReader;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\ReengagementAnswer;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

#[CoversClass(LootDraw::class)]
#[CoversClass(LootDrawRefused::class)]
final class LootDrawTest extends TestCase
{
    private const string SEED = '00112233445566778899aabbccddeeff00112233445566778899aabbccddeeff';

    private const string NEW_SEED = 'ffeeddccbbaa99887766554433221100ffeeddccbbaa99887766554433221100';

    public function testTheIdentifierOfADrawIsThatOfItsUnit(): void
    {
        $id = LootDraw::idOf('1042', 'product:shirt', 'loot', 1);

        self::assertSame(substr(hash('sha256', '["1042","product:shirt","loot",1]'), 0, 32), $id);
        self::assertNotSame($id, LootDraw::idOf('1042', 'product:shirt', 'loot', 2));
        self::assertNotSame($id, LootDraw::idOf('1042', 'product:shirt', 'other', 1));
        self::assertNotSame($id, LootDraw::idOf('1042', 'product:mug', 'loot', 1));
        self::assertNotSame($id, LootDraw::idOf('1043', 'product:shirt', 'loot', 1));
    }

    public function testACommittedDrawKeepsItsSeedAndShowsItsCommitment(): void
    {
        $at = new DateTimeImmutable('2026-11-08T10:00:00Z');
        $id = LootDraw::idOf('1042', 'product:shirt', 'loot', 2);
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 2, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), ['a', 'b'], $at);

        self::assertSame($id, $draw->id());
        self::assertSame('1042', $draw->orderNumber());
        self::assertSame('product:shirt', $draw->line());
        self::assertSame('loot', $draw->option());
        self::assertSame(2, $draw->unit());
        self::assertSame('loot-box:starter', $draw->drawer());
        self::assertSame(Seed::fromHex(self::SEED)->commitment($draw->pending()->nonce)->hex, $draw->commitment());
        self::assertSame(PendingDraw::restore(self::SEED)->commitmentTo(Shop::catalog()->box('starter')), $draw->boxCommitment());
        self::assertSame($draw->boxCommitment(), $draw->shownCommitment());
        self::assertSame(self::SEED, $draw->pending()->seed->hex());
        self::assertSame($id, $draw->clientSeedOfReveal());
        self::assertNull($draw->revealedSeed());
        self::assertSame(0, $draw->pending()->nonce);
        self::assertSame(['a', 'b'], $draw->texts());
        self::assertEquals($at, $draw->createdAt());
        self::assertFalse($draw->isRevealed());
        self::assertNull($draw->revealedAt());
        self::assertNull($draw->drawn());
        self::assertNull($draw->proof());
        self::assertNull($draw->result(Shop::catalog()->box('starter')));
    }

    public function testItsDatesAreGivenInUtc(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable('2026-11-08T10:00:00-05:00'));
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $box, new DateTimeImmutable('2026-11-08T11:00:00-05:00'));
        $draw->accept(new DateTimeImmutable('2026-11-08T12:00:00-05:00'));
        $draw->reveal(new LootDrawer()->reveal($box, $draw->pending(), $draw->id()), 'drawn', new DateTimeImmutable('2026-11-08T13:00:00-05:00'));

        $physical = LootDraw::physical('1042', 'product:shirt', 'loot', 2, 'loot-box:starter', LootResult::ofFaces($box, [3, 6], DrawSource::Physical), 'drawn', new DateTimeImmutable('2026-11-08T20:00:00-05:00'));

        self::assertSame(
            ['2026-11-08 15:00:00 UTC', '2026-11-08 16:00:00 UTC', '2026-11-08 17:00:00 UTC', '2026-11-08 18:00:00 UTC', '2026-11-09 01:00:00 UTC', '2026-11-09 01:00:00 UTC'],
            array_map(static fn (?DateTimeImmutable $at): ?string => $at?->format('Y-m-d H:i:s e'), [$draw->createdAt(), $draw->offeredAt(), $draw->answeredAt(), $draw->revealedAt(), $physical->createdAt(), $physical->revealedAt()]),
        );
    }

    public function testTheRevealIsRecordedOnce(): void
    {
        $box = Shop::catalog()->box('starter');
        $id = LootDraw::idOf('1042', 'product:shirt', 'loot', 1);
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable('2026-11-08T10:00:00Z'));
        $revealed = new LootDrawer()->reveal($box, $draw->pending(), $id);
        $at = new DateTimeImmutable('2026-11-08T11:00:00Z');
        $draw->reveal($revealed, 'drawn text', $at);

        self::assertTrue($draw->isRevealed());
        self::assertEquals($at, $draw->revealedAt());
        self::assertSame('drawn text', $draw->drawn());
        self::assertSame($revealed->proof(), $draw->proof());
        self::assertSame($draw->boxCommitment(), $draw->proof()['box_commitment']);
        self::assertSame(self::SEED, $draw->revealedSeed());
        self::assertSame($id, $draw->proof()['client_seed']);
        self::assertNull($draw->texts());
        $result = $draw->result($box);
        self::assertInstanceOf(LootResult::class, $result);
        self::assertSame($revealed->result->faces(), $result->faces());
        self::assertSame(DrawSource::Verifiable, $result->source);

        $this->expectExceptionObject(LootDrawRefused::alreadyRevealed($id));

        $draw->reveal($revealed, 'again', $at);
    }

    public function testARevealWithAnotherClientSeedIsRefused(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());

        $this->expectExceptionObject(LootDrawRefused::notCommitted('1042', 'product:shirt', 'loot', 1));

        $draw->reveal(new LootDrawer()->reveal($box, $draw->pending(), 'words of a browser'), 'x', new DateTimeImmutable());
    }

    public function testARevealOfAnotherSeedIsRefused(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());

        $this->expectExceptionObject(LootDrawRefused::notCommitted('1042', 'product:shirt', 'loot', 1));

        $draw->reveal(new LootDrawer()->reveal($box, PendingDraw::restore(str_repeat('ab', 32)), $draw->id()), 'x', new DateTimeImmutable());
    }

    public function testARevealFromAnotherVersionOfTheBoxIsRefused(): void
    {
        $catalogue = Shop::CATALOGUE;
        $catalogue['tables']['rings']['entries'][2]['name'] = 'Brass ring';
        $changed = new CatalogReader()->read($catalogue)->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());

        try {
            $draw->reveal(new LootDrawer()->reveal($changed, $draw->pending(), $draw->id()), 'x', new DateTimeImmutable());
            self::fail('A draw revealed from a box changed since its commitment was shown was recorded.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::boxChanged($draw->id()), $lootDrawRefused);
        }

        self::assertFalse($draw->isRevealed());
        self::assertNull($draw->proof());
    }

    public function testANewCommitmentIsOfferedFromANewSeedToTheBoxAsItStands(): void
    {
        $box = Shop::catalog()->box('starter');
        $changed = $this->changedBox();
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable('2026-11-08T10:00:00Z'));
        $first = $draw->shownCommitment();

        self::assertTrue($draw->isBoundTo($box));
        self::assertFalse($draw->isBoundTo($changed));
        self::assertFalse($draw->awaitsAnswer());
        self::assertNull($draw->offeredCommitment());
        self::assertNull($draw->offeredAt());

        $at = new DateTimeImmutable('2026-11-09T09:00:00Z');
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $changed, $at);

        self::assertTrue($draw->awaitsAnswer());
        self::assertSame(PendingDraw::restore(self::NEW_SEED)->commitmentTo($changed), $draw->offeredCommitment());
        self::assertEquals($at, $draw->offeredAt());
        self::assertNull($draw->answer());
        self::assertNull($draw->answeredAt());
        self::assertFalse($draw->isRefused());
        self::assertSame($first, $draw->shownCommitment());
        self::assertSame($first, $draw->firstCommitment());
        self::assertSame(self::SEED, $draw->pending()->seed->hex());
        self::assertSame(Seed::fromHex(self::SEED)->commitment(0)->hex, $draw->commitment());

        $this->expectExceptionObject(LootDrawRefused::awaitsAnswer($draw->id()));

        $draw->reveal(new LootDrawer()->reveal($box, $draw->pending(), $draw->id()), 'x', $at);
    }

    public function testAnAcceptedCommitmentBindsTheDrawToTheNewSeedAndTheBoxAsItStands(): void
    {
        $box = Shop::catalog()->box('starter');
        $changed = $this->changedBox();
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable('2026-11-08T10:00:00Z'));
        $first = $draw->shownCommitment();
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $changed, new DateTimeImmutable('2026-11-09T09:00:00Z'));
        $offered = $draw->offeredCommitment();
        $at = new DateTimeImmutable('2026-11-09T09:30:00Z');
        $draw->accept($at);

        self::assertSame(ReengagementAnswer::Accepted, $draw->answer());
        self::assertEquals($at, $draw->answeredAt());
        self::assertFalse($draw->awaitsAnswer());
        self::assertFalse($draw->isRefused());
        self::assertSame(self::NEW_SEED, $draw->pending()->seed->hex());
        self::assertSame(Seed::fromHex(self::NEW_SEED)->commitment(0)->hex, $draw->commitment());
        self::assertSame($offered, $draw->boxCommitment());
        self::assertSame($offered, $draw->shownCommitment());
        self::assertSame($first, $draw->firstCommitment());
        self::assertTrue($draw->isBoundTo($changed));
        self::assertFalse($draw->isBoundTo($box));

        $revealed = new LootDrawer()->reveal($changed, $draw->pending(), $draw->id());
        $draw->reveal($revealed, 'drawn', $at);

        self::assertSame($offered, $draw->proof()['box_commitment'] ?? null);
        self::assertSame(self::NEW_SEED, $draw->revealedSeed());
        self::assertSame($revealed->result->faces(), $draw->result($changed)?->faces());
    }

    public function testAnAcceptedCommitmentIsNotRevealedFromTheFirstSeedNorTheFirstBox(): void
    {
        $box = Shop::catalog()->box('starter');
        $changed = $this->changedBox();
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $changed, new DateTimeImmutable());
        $draw->accept(new DateTimeImmutable());

        try {
            $draw->reveal(new LootDrawer()->reveal($changed, PendingDraw::restore(self::SEED), $draw->id()), 'x', new DateTimeImmutable());
            self::fail('A draw was revealed from the seed its accepted commitment replaced.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::notCommitted('1042', 'product:shirt', 'loot', 1), $lootDrawRefused);
        }

        $this->expectExceptionObject(LootDrawRefused::boxChanged($draw->id()));

        $draw->reveal(new LootDrawer()->reveal($box, $draw->pending(), $draw->id()), 'x', new DateTimeImmutable());
    }

    public function testABoxChangedAgainAfterAnAcceptedCommitmentIsOfferedAgain(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $this->changedBox(), new DateTimeImmutable());
        $draw->accept(new DateTimeImmutable());

        $third = str_repeat('5a', 32);
        $draw->offer(PendingDraw::restore($third), $box, new DateTimeImmutable());

        self::assertTrue($draw->awaitsAnswer());
        self::assertNull($draw->answer());
        self::assertNull($draw->answeredAt());
        self::assertSame(PendingDraw::restore($third)->commitmentTo($box), $draw->offeredCommitment());

        $draw->accept(new DateTimeImmutable());

        self::assertSame($third, $draw->pending()->seed->hex());
        self::assertTrue($draw->isBoundTo($box));
    }

    public function testAnOfferNotAnsweredIsReplaced(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $this->changedBox(), new DateTimeImmutable('2026-11-09'));

        $third = str_repeat('5a', 32);
        $draw->offer(PendingDraw::restore($third), $box, new DateTimeImmutable('2026-11-10T00:00:00Z'));

        self::assertSame(PendingDraw::restore($third)->commitmentTo($box), $draw->offeredCommitment());
        self::assertSame('2026-11-10', $draw->offeredAt()?->format('Y-m-d'));
    }

    public function testARefusedCommitmentIsNeverDrawn(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), $box, null, new DateTimeImmutable());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $this->changedBox(), new DateTimeImmutable());

        $at = new DateTimeImmutable('2026-11-09T10:00:00Z');
        $draw->refuse($at);

        self::assertTrue($draw->isRefused());
        self::assertSame(ReengagementAnswer::Refused, $draw->answer());
        self::assertEquals($at, $draw->answeredAt());
        self::assertFalse($draw->awaitsAnswer());
        self::assertSame(LootDraw::REFUSED, $draw->drawn());
        self::assertFalse($draw->isRevealed());
        self::assertNull($draw->result($box));
        self::assertSame(self::SEED, $draw->pending()->seed->hex());
        self::assertSame($draw->firstCommitment(), $draw->shownCommitment());

        foreach ([
            static fn () => $draw->reveal(new LootDrawer()->reveal($box, $draw->pending(), $draw->id()), 'x', $at),
            static fn () => $draw->enter(LootResult::ofFaces($box, [1, 1], DrawSource::Physical), 'x', $at),
            static fn () => $draw->offer(PendingDraw::restore(str_repeat('5a', 32)), $box, $at),
        ] as $refused) {
            try {
                $refused();
                self::fail('A draw whose new commitment was refused was changed.');
            } catch (LootDrawRefused $lootDrawRefused) {
                self::assertEquals(LootDrawRefused::refusedByBuyer($draw->id()), $lootDrawRefused);
            }
        }

        $this->expectExceptionObject(LootDrawRefused::noOffer($draw->id()));

        $draw->accept($at);
    }

    public function testOnlyAnOfferAwaitingAnAnswerIsAnswered(): void
    {
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());

        foreach ([static fn () => $draw->accept(new DateTimeImmutable()), static fn () => $draw->refuse(new DateTimeImmutable())] as $answer) {
            try {
                $answer();
                self::fail('A draw without a new commitment was answered.');
            } catch (LootDrawRefused $lootDrawRefused) {
                self::assertEquals(LootDrawRefused::noOffer($draw->id()), $lootDrawRefused);
            }
        }

        self::assertNull($draw->answer());
        self::assertNull($draw->drawn());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $this->changedBox(), new DateTimeImmutable());
        $draw->accept(new DateTimeImmutable());

        $this->expectExceptionObject(LootDrawRefused::noOffer($draw->id()));

        $draw->refuse(new DateTimeImmutable());
    }

    public function testANewCommitmentNeedsASeedTheDrawNeverUsed(): void
    {
        $changed = $this->changedBox();
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());

        try {
            $draw->offer(PendingDraw::restore(self::SEED), $changed, new DateTimeImmutable());
            self::fail('A new commitment reused the first seed, which the shop knew when the box changed.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::seedReused($draw->id()), $lootDrawRefused);
        }

        self::assertFalse($draw->awaitsAnswer());
        $draw->offer(PendingDraw::restore(self::NEW_SEED), $changed, new DateTimeImmutable());

        $this->expectExceptionObject(LootDrawRefused::seedReused($draw->id()));

        $draw->offer(PendingDraw::restore(self::NEW_SEED), $changed, new DateTimeImmutable());
    }

    public function testNoNewCommitmentForDrawsRevealedOrEntered(): void
    {
        $box = Shop::catalog()->box('starter');
        $physical = LootDraw::physical('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', LootResult::ofFaces($box, [3, 6], DrawSource::Physical), 'x', new DateTimeImmutable());

        self::assertTrue($physical->isBoundTo($this->changedBox()));

        $this->expectExceptionObject(LootDrawRefused::alreadyRevealed($physical->id()));

        $physical->offer(PendingDraw::restore(self::NEW_SEED), $box, new DateTimeImmutable());
    }

    public function testPhysicalDiceAreEnteredWithoutACommitment(): void
    {
        $box = Shop::catalog()->box('starter');
        $at = new DateTimeImmutable('2026-11-08T12:00:00Z');
        $draw = LootDraw::physical('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', LootResult::ofFaces($box, [3, 6], DrawSource::Physical), '3-6: Gold ring, Bare head', $at);

        self::assertNull($draw->commitment());
        self::assertNull($draw->boxCommitment());
        self::assertNull($draw->shownCommitment());
        self::assertNull($draw->proof());
        self::assertNull($draw->revealedSeed());
        self::assertTrue($draw->isRevealed());
        self::assertEquals($at, $draw->createdAt());
        self::assertEquals($at, $draw->revealedAt());
        self::assertSame('3-6: Gold ring, Bare head', $draw->drawn());
        self::assertSame([3, 6], $draw->result($box)?->faces());
        self::assertSame(DrawSource::Physical, $draw->result($box)->source);

        $this->expectExceptionObject(LootDrawRefused::notCommitted('1042', 'product:shirt', 'loot', 1));

        $draw->pending();
    }

    public function testPhysicalDiceTakeThePlaceOfACommittedDrawNotRevealed(): void
    {
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(self::SEED), Shop::catalog()->box('starter'), null, new DateTimeImmutable());
        $draw->enter(LootResult::ofFaces($box, [1, 2], DrawSource::Physical), '1-2: Copper ring, Hood', new DateTimeImmutable());

        self::assertSame(DrawSource::Physical, $draw->result($box)?->source);
        self::assertNull($draw->proof());
        self::assertNull($draw->revealedSeed());

        $this->expectException(LootDrawRefused::class);
        $this->expectExceptionMessageIsOrContains('was revealed already; a draw is made once.');

        $draw->enter(LootResult::ofFaces($box, [1, 2], DrawSource::Physical), 'again', new DateTimeImmutable());
    }

    public function testTheRefusals(): void
    {
        self::assertSame('The order 1042 has no line product:x.', LootDrawRefused::unknownLine('1042', 'product:x')->getMessage());
        self::assertSame('The option loot of line product:x is not a box left to draw.', LootDrawRefused::notToDraw('product:x', 'loot')->getMessage());
        self::assertSame('The line product:x sells 2 units; 3 codes were given, one per unit.', LootDrawRefused::unitCount('product:x', 2, 3)->getMessage());
        self::assertSame('The option epitaph of line product:x has no list to draw a text from: none.', LootDrawRefused::noEntries('product:x', 'epitaph', 'none.')->getMessage());
        self::assertSame('The draw of unit 2 of option loot on line product:x of order 1042 was never committed: commit the draws of an order when it is placed.', LootDrawRefused::notCommitted('1042', 'product:x', 'loot', 2)->getMessage());
        self::assertSame('The draw abc was revealed already; a draw is made once.', LootDrawRefused::alreadyRevealed('abc')->getMessage());
        self::assertSame('No draw has the identifier abc.', LootDrawRefused::unknownDraw('abc')->getMessage());
        self::assertSame("The draw abc awaits the buyer's answer to the new commitment offered since its box changed: accepted, it is drawn; refused, it is refunded.", LootDrawRefused::awaitsAnswer('abc')->getMessage());
        self::assertSame('No new commitment of the draw abc awaits an answer.', LootDrawRefused::noOffer('abc')->getMessage());
        self::assertSame('The buyer refused the new commitment of the draw abc; it is never drawn.', LootDrawRefused::refusedByBuyer('abc')->getMessage());
        self::assertSame('A new commitment of the draw abc needs a seed it never used.', LootDrawRefused::seedReused('abc')->getMessage());
        self::assertSame('No completed payment of the order 1042 has 25.00 CAD left to refund.', LootDrawRefused::notRefundable('1042', '25.00 CAD')->getMessage());
        self::assertSame('The box of the draw abc changed since its commitment was shown to the buyer; it is drawn only from the box the buyer paid for, or from the box as it stands once the buyer accepts the new commitment offered.', LootDrawRefused::boxChanged('abc')->getMessage());
    }

    private function changedBox(): LootBox
    {
        $catalogue = Shop::CATALOGUE;
        $catalogue['tables']['rings']['entries'][2]['name'] = 'Brass ring';

        return new CatalogReader()->read($catalogue)->box('starter');
    }
}

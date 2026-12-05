<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpEconomy\Audit;
use Tilttek\LarpEconomy\Circulation;
use Tilttek\LarpEconomy\CoinMove;
use Tilttek\LarpEconomy\CoinMovement;
use Tilttek\LarpEconomy\Economy;
use Tilttek\LarpEconomy\Event\CoinsMoved;
use Tilttek\LarpEconomy\Exception\CoinMovementConflict;
use Tilttek\LarpEconomy\Exception\InsufficientCoins;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\LarpEconomy\Holder;
use Tilttek\LarpEconomy\Tests\Unit\Fixture\RecordingDispatcher;
use Tilttek\Points\Account;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\Movement;
use Tilttek\Points\MovementKey;
use Tilttek\Points\MovementKind;

#[CoversClass(Economy::class)]
#[CoversClass(CoinMovement::class)]
#[CoversClass(CoinMove::class)]
#[CoversClass(Circulation::class)]
#[CoversClass(Audit::class)]
#[CoversClass(CoinsMoved::class)]
#[CoversClass(InsufficientCoins::class)]
#[CoversClass(CoinMovementConflict::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class EconomyTest extends TestCase
{
    private InMemoryLedger $ledger;

    private MockClock $clock;

    private RecordingDispatcher $events;

    private Economy $economy;

    private Holder $aria;

    private Holder $borin;

    private Holder $merchant;

    #[Override]
    protected function setUp(): void
    {
        $this->ledger = new InMemoryLedger();
        $this->clock = new MockClock('2027-07-14 10:00:00 UTC');
        $this->events = new RecordingDispatcher();
        $this->economy = new Economy($this->ledger, $this->clock, $this->events, CoinSystemTest::system());
        $this->aria = Holder::character(ResourceReference::of('character', '7'));
        $this->borin = Holder::character(ResourceReference::of('character', '8'));
        $this->merchant = Holder::npc('merchant');
    }

    public function testTheMintStrikesCoinsIntoAPurse(): void
    {
        $minted = $this->economy->mint($this->aria, 1237, 'start/aria', 'game-start');

        self::assertSame('start/aria', $minted->key);
        self::assertSame('issuance:larp-economy.mint', $minted->from);
        self::assertSame('member:character:7', $minted->to);
        self::assertSame(1237, $minted->amount);
        self::assertSame(1, $minted->position);
        self::assertTrue($minted->new);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:00:00 UTC'), $minted->at);
        self::assertSame(1237, $this->economy->balance($this->aria));
        self::assertSame(['gold' => 12, 'silver' => 3, 'copper' => 7], $this->economy->purse($this->aria)->toArray());
        self::assertEquals([new CoinsMoved('start/aria', 'issuance:larp-economy.mint', 'member:character:7')], $this->events->events);
        self::assertSame(MovementKind::Granted, $this->ledger->find(MovementKey::fromString('larp-economy.coins:start/aria'))?->movement->kind);
        self::assertSame('game-start', $this->ledger->find(MovementKey::fromString('larp-economy.coins:start/aria'))->movement->cause);
    }

    public function testAReplayedMovementMovesNothingAndDispatchesNothing(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $this->clock->sleep(60);
        $replayed = $this->economy->mint($this->aria, 100, 'start/aria');

        self::assertFalse($replayed->new);
        self::assertSame(1, $replayed->position);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:00:00 UTC'), $replayed->at);
        self::assertSame(100, $this->economy->balance($this->aria));
        self::assertCount(1, $this->events->events);
    }

    public function testAKeyWrittenForAnotherMovementIsAConflict(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');

        try {
            $this->economy->mint($this->aria, 200, 'start/aria');
            self::fail('The conflict was not seen.');
        } catch (CoinMovementConflict $coinMovementConflict) {
            self::assertSame('The key "start/aria" is already written for another movement of coins.', $coinMovementConflict->getMessage());
            self::assertInstanceOf(MovementConflict::class, $coinMovementConflict->getPrevious());
        }
    }

    public function testAPaymentMovesCoinsFromOnePurseToAnother(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $paid = $this->economy->pay($this->aria, $this->merchant, 30, 'buy/sword', 'a sword');

        self::assertSame('member:character:7', $paid->from);
        self::assertSame('redemption:larp-economy.npc.merchant', $paid->to);
        self::assertSame(70, $this->economy->balance($this->aria));
        self::assertSame(30, $this->economy->balance($this->merchant));
        self::assertSame(MovementKind::Transferred, $this->ledger->find(MovementKey::fromString('larp-economy.coins:buy/sword'))?->movement->kind);
        self::assertEquals(new CoinsMoved('buy/sword', 'member:character:7', 'redemption:larp-economy.npc.merchant'), $this->events->events[1]);
    }

    public function testAPurseNeverGoesBelowZero(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $this->economy->pay($this->aria, $this->merchant, 100, 'buy/all');

        try {
            $this->economy->pay($this->aria, $this->merchant, 1, 'buy/more');
            self::fail('The purse went below zero.');
        } catch (InsufficientCoins $insufficientCoins) {
            self::assertSame('The purse of "character:7" does not hold 1; nothing was moved.', $insufficientCoins->getMessage());
            self::assertInstanceOf(InsufficientPoints::class, $insufficientCoins->getPrevious());
        }

        self::assertSame(0, $this->economy->balance($this->aria));
        self::assertCount(2, $this->events->events);
    }

    public function testAHolderTheGamePlaysPaysOnlyWhatItHolds(): void
    {
        $this->expectException(InsufficientCoins::class);
        $this->expectExceptionMessageIsOrContains('The purse of "npc:merchant" does not hold 5; nothing was moved.');

        $this->economy->pay($this->merchant, $this->aria, 5, 'change');
    }

    public function testAWithdrawalTakesCoinsOutOfTheGame(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $taxed = $this->economy->withdraw($this->aria, 10, 'tax/aria/1', 'tax');

        self::assertSame('redemption:larp-economy.sink', $taxed->to);
        self::assertSame(90, $this->economy->balance($this->aria));
        self::assertSame(MovementKind::Spent, $this->ledger->find(MovementKey::fromString('larp-economy.coins:tax/aria/1'))?->movement->kind);

        $this->expectException(InsufficientCoins::class);

        $this->economy->withdraw($this->aria, 91, 'fine/aria/1');
    }

    public function testTheCirculationIsWhatWasStruckLessWhatWasWithdrawn(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $this->economy->mint($this->borin, 50, 'start/borin');
        $this->economy->pay($this->aria, $this->merchant, 30, 'buy/sword');
        $this->economy->withdraw($this->merchant, 20, 'tax/merchant');

        $circulation = $this->economy->circulation();

        self::assertSame(150, $circulation->minted);
        self::assertSame(20, $circulation->withdrawn);
        self::assertSame(130, $circulation->inCirculation);
    }

    public function testAnAuditOfEveryPurseIsBalanced(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $this->economy->mint($this->borin, 50, 'start/borin');
        $this->economy->pay($this->aria, $this->merchant, 30, 'buy/sword');

        $audit = $this->economy->audit($this->aria, $this->borin, $this->merchant, $this->aria);

        self::assertTrue($audit->isBalanced());
        self::assertSame(0, $audit->unaccounted);
        self::assertSame(150, $audit->held);
        self::assertSame(['character:7' => 70, 'character:8' => 50, 'npc:merchant' => 30], $audit->purses);
        self::assertSame(150, $audit->circulation->inCirculation);
    }

    public function testAnAuditMissingAPurseIsNotBalanced(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria');
        $this->economy->mint($this->borin, 50, 'start/borin');

        $audit = $this->economy->audit($this->aria);

        self::assertFalse($audit->isBalanced());
        self::assertSame(50, $audit->unaccounted);
    }

    public function testAnAuditReadsAtMostTenThousandPurses(): void
    {
        $holders = array_map(static fn (int $i): Holder => Holder::npc('chest-'.$i), range(1, 10_000));

        self::assertCount(10_000, $this->economy->audit(...$holders)->purses);

        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('An audit reads at most 10000 purses; 10001 are listed.');

        $this->economy->audit(Holder::npc('chest-0'), ...$holders);
    }

    public function testAStatementListsThePurseMovementsWithTheirCounterpart(): void
    {
        $this->economy->mint($this->aria, 100, 'start/aria', 'game-start');
        $this->economy->mint($this->borin, 100, 'start/borin');

        $this->clock->sleep(60);
        $this->economy->pay($this->aria, $this->merchant, 30, 'buy/sword');
        $this->economy->pay($this->merchant, $this->aria, 5, 'change');

        $statement = $this->economy->statement($this->aria);

        self::assertEquals([
            new CoinMove(1, 'start/aria', 100, 'issuance:larp-economy.mint', new DateTimeImmutable('2027-07-14 10:00:00 UTC'), 'game-start'),
            new CoinMove(3, 'buy/sword', -30, 'redemption:larp-economy.npc.merchant', new DateTimeImmutable('2027-07-14 10:01:00 UTC'), null),
            new CoinMove(4, 'change', 5, 'redemption:larp-economy.npc.merchant', new DateTimeImmutable('2027-07-14 10:01:00 UTC'), null),
        ], $statement);
        self::assertSame([3, 4], array_map(static fn (CoinMove $move): int => $move->position, $this->economy->statement($this->aria, 1)));
        self::assertSame([1], array_map(static fn (CoinMove $move): int => $move->position, $this->economy->statement($this->aria, 0, 1)));
    }

    public function testAStatementShowsTheLedgerKeyOfAMovementWrittenElsewhere(): void
    {
        $this->ledger->append(new Movement(MovementKey::fromString('import:1'), MovementKind::Granted, 'crowns', Account::issuance('import'), $this->aria->account(), 7, $this->clock->now()), $this->clock->now());
        $this->ledger->append(new Movement(MovementKey::fromString('other:1'), MovementKind::Granted, 'favours', Account::issuance('import'), $this->aria->account(), 7, $this->clock->now()), $this->clock->now());

        self::assertSame(['import:1'], array_map(static fn (CoinMove $move): string => $move->key, $this->economy->statement($this->aria)));
    }

    public function testAStatementHoldsFiftyMovementsUnlessAsked(): void
    {
        for ($i = 1; $i <= 51; ++$i) {
            $this->economy->mint($this->aria, 1, 'k'.$i);
        }

        self::assertCount(50, $this->economy->statement($this->aria));
        self::assertCount(51, $this->economy->statement($this->aria, 0, 51));
    }

    public function testAStatementHoldsOneToAThousandMovements(): void
    {
        self::assertSame([], $this->economy->statement($this->aria, 0, 1000));

        try {
            $this->economy->statement($this->aria, 0, 1001);
            self::fail('A statement of 1001 movements was read.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertSame('A statement holds at most 1000 movements; 1001 is too many.', $invalidLarpEconomy->getMessage());
        }

        try {
            $this->economy->statement($this->aria, -1);
            self::fail('A statement before the ledger was read.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidPoints::class, $invalidLarpEconomy->getPrevious());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => ['', 'A key of coins is 1 to 200 bytes; this one is 0.'];
        yield 'too long' => [str_repeat('k', 201), 'A key of coins is 1 to 200 bytes; this one is 201.'];
        yield 'a space' => ['buy sword', 'A movement key cannot contain whitespace or control characters.'];
    }

    #[DataProvider('invalidKeys')]
    public function testAnInvalidKeyIsRefused(string $key, string $message): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains($message);

        $this->economy->mint($this->aria, 1, $key);
    }

    public function testAKeyIsAtMostTwoHundredBytes(): void
    {
        self::assertSame(str_repeat('k', 200), $this->economy->mint($this->aria, 1, str_repeat('k', 200))->key);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCauses(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('c', 256)];
        yield 'a control character' => ["tax\n"];
        yield 'a delete character' => ["tax\x7F"];
    }

    #[DataProvider('invalidCauses')]
    public function testAnInvalidCauseIsRefused(string $cause): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A cause is 1 to 255 bytes without control characters.');

        $this->economy->mint($this->aria, 1, 'k', $cause);
    }

    public function testACauseIsAtMostTwoHundredFiftyFiveBytes(): void
    {
        $this->economy->mint($this->aria, 1, 'k', str_repeat('c', 255));

        self::assertSame(str_repeat('c', 255), $this->economy->statement($this->aria)[0]->cause);
    }

    public function testAMovementOfNothingIsRefusedWithItsCause(): void
    {
        try {
            $this->economy->mint($this->aria, 0, 'k');
            self::fail('Nothing was moved.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidPoints::class, $invalidLarpEconomy->getPrevious());
            self::assertStringContainsString('A movement moves 1 to', $invalidLarpEconomy->getMessage());
        }
    }

    public function testAPurseDoesNotPayItself(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A movement goes from one account to another');

        $this->economy->pay($this->aria, $this->aria, 1, 'k');
    }
}

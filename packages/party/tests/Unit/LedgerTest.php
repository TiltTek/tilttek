<?php

declare(strict_types=1);

namespace Tilttek\Party\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Party\Change;
use Tilttek\Party\Exception\InvalidParty;
use Tilttek\Party\Exception\PartyRefused;
use Tilttek\Party\Exception\UnknownParty;
use Tilttek\Party\LedgerEntry;
use Tilttek\Party\Limits;
use Tilttek\Party\Parties;
use Tilttek\Party\Store\InMemoryPartyStore;

#[CoversClass(LedgerEntry::class)]
#[CoversClass(Parties::class)]
#[CoversClass(InMemoryPartyStore::class)]
final class LedgerTest extends TestCase
{
    private MockClock $clock;

    private InMemoryPartyStore $store;

    private Parties $parties;

    private ResourceReference $party;

    private ResourceReference $gm;

    private ResourceReference $ada;

    private ResourceReference $bo;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-26 19:00:00', 'UTC');
        $this->store = new InMemoryPartyStore();
        $this->parties = new Parties($this->store, $this->clock);
        $this->party = ResourceReference::of('party', '7');
        $this->gm = ResourceReference::of('player', '1');
        $this->ada = ResourceReference::of('character', '1');
        $this->bo = ResourceReference::of('character', '2');
        $this->parties->form($this->party, ResourceReference::of('campaign', '3'), 'Lanterns');
        $this->parties->join($this->party, $this->ada);
        $this->parties->join($this->party, $this->bo);
    }

    public function testCoinsThatMoveAreWrittenWithTheirAmount(): void
    {
        $this->parties->deposit($this->party, 'gp', 251, $this->gm);
        $this->clock->modify('+1 hour');
        $this->parties->withdraw($this->party, 'gp', 40, $this->ada);
        $this->parties->distribute($this->party, 'gp', null, $this->gm);

        self::assertSame([
            '4 distributed gp - 105 character:2 - player:1',
            '3 distributed gp - 105 character:1 - player:1',
            '2 withdrawn gp - 40 - - character:1',
            '1 deposited gp - 251 - - player:1',
        ], $this->lines());

        $entries = $this->parties->ledger($this->party);
        self::assertSame(['2026-12-26 20:00:00', '2026-12-26 19:00:00'], [$entries[2]->at->format('Y-m-d H:i:s'), $entries[3]->at->format('Y-m-d H:i:s')]);
        self::assertTrue($entries[0]->isCoins());
    }

    public function testLootThatMovesIsWrittenWithItsNameAndQuantity(): void
    {
        $this->parties->addLoot($this->party, 'rope', 'Silk rope', 3, $this->ada, $this->gm);
        $this->parties->giveLoot($this->party, 'rope', $this->bo, $this->ada);
        $this->parties->removeLoot($this->party, 'rope', 2, $this->bo);
        $this->parties->giveLoot($this->party, 'rope', null);
        $this->parties->removeLoot($this->party, 'rope', 1);

        self::assertSame([
            '5 loot_removed rope Silk rope 1 - - -',
            '4 loot_given rope Silk rope 1 - character:2 -',
            '3 loot_removed rope Silk rope 2 character:2 - character:2',
            '2 loot_given rope Silk rope 3 character:2 character:1 character:1',
            '1 loot_added rope Silk rope 3 character:1 - player:1',
        ], $this->lines());
        self::assertFalse($this->parties->ledger($this->party)[0]->isCoins());
    }

    public function testNothingIsWrittenWhenNothingMoves(): void
    {
        $this->parties->deposit($this->party, 'cp', 1);
        $this->parties->addLoot($this->party, 'rope', 'Rope', 1, $this->ada);

        $this->parties->distribute($this->party, 'cp');
        $this->parties->giveLoot($this->party, 'rope', $this->ada);

        try {
            $this->parties->withdraw($this->party, 'cp', 2);
            self::fail('The purse holds one coin.');
        } catch (PartyRefused) {
        }

        self::assertSame(2, $this->store->lastLedgerNumber('party:7'));
    }

    public function testLootLeftByAMemberIsWrittenAsBackInTheStash(): void
    {
        $this->parties->addLoot($this->party, 'rope', 'Rope', 1, $this->ada);
        $this->parties->addLoot($this->party, 'torch', 'Torch', 4, $this->bo);

        $this->parties->leave($this->party, $this->ada, $this->gm);

        self::assertSame('3 loot_given rope Rope 1 - character:1 player:1', $this->lines()[0]);
        self::assertCount(3, $this->lines());
        self::assertTrue($this->parties->lootItem($this->party, 'rope')->isInStash());
    }

    public function testAnErasedMemberIsNamedByNoLineOfAnyParty(): void
    {
        $other = ResourceReference::of('party', '8');
        $this->parties->form($other, ResourceReference::of('campaign', '3'), 'Others');
        $this->parties->deposit($other, 'gp', 5, $this->ada);
        $this->parties->deposit($this->party, 'gp', 10, $this->bo);
        $this->parties->distribute($this->party, 'gp', null, $this->ada);
        $this->parties->addLoot($this->party, 'rope', 'Rope', 1, $this->ada, $this->bo);

        $this->parties->forget($this->ada);

        self::assertSame([
            '5 loot_given rope Rope 1 - - - erased',
            '4 loot_added rope Rope 1 - - character:2 erased',
            '3 distributed gp - 5 character:2 - - erased',
            '2 distributed gp - 5 - - - erased',
            '1 deposited gp - 10 - - character:2',
        ], $this->lines());
        self::assertSame(['1 deposited gp - 5 - - - erased'], $this->lines($other));
        self::assertSame([], $this->store->ledgerNaming($this->ada));

        $this->parties->forget($this->bo);

        self::assertSame('5 loot_given rope Rope 1 - - - erased', $this->lines()[0]);
        self::assertSame('1 deposited gp - 10 - - - erased', $this->lines()[4]);
    }

    public function testTheLedgerIsReadPageByPage(): void
    {
        for ($i = 1; $i <= 51; ++$i) {
            $this->parties->deposit($this->party, 'gp', $i);
        }

        $first = $this->parties->ledger($this->party);
        self::assertCount(50, $first);
        self::assertSame([51, 2], [$first[0]->number, $first[49]->number]);
        self::assertSame([1], $this->numbers($this->parties->ledger($this->party, 50, 2)));
        self::assertSame([51], $this->numbers($this->parties->ledger($this->party, 1)));
        self::assertCount(51, $this->parties->ledger($this->party, 200));
    }

    public function testTheOldestLinesAreDroppedBeyondTheLimit(): void
    {
        $parties = new Parties($this->store, $this->clock, new Limits(ledgerPerParty: 2));
        $parties->deposit($this->party, 'gp', 1);
        $parties->deposit($this->party, 'gp', 1);
        self::assertSame([2, 1], $this->numbers($parties->ledger($this->party)));

        $parties->deposit($this->party, 'gp', 1);
        self::assertSame([3, 2], $this->numbers($parties->ledger($this->party)));

        $parties->distribute($this->party, 'gp');
        self::assertSame([5, 4], $this->numbers($parties->ledger($this->party)));
    }

    public function testRemovingLinesOfAPartyWithoutALedgerDoesNothing(): void
    {
        $this->store->removeLedgerThrough('party:9', 3);

        self::assertSame(0, $this->store->lastLedgerNumber('party:9'));
    }

    #[DataProvider('badPages')]
    public function testAPageIsBounded(int $limit, string $message): void
    {
        $this->expectException(InvalidParty::class);
        $this->expectExceptionMessageIsOrContains($message);

        $this->parties->ledger($this->party, $limit);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function badPages(): iterable
    {
        yield 'none' => [0, 'A page of a ledger is 1 to 200 lines; 0 is not.'];
        yield 'too many' => [201, 'A page of a ledger is 1 to 200 lines; 201 is not.'];
    }

    public function testTheLedgerOfAnUnknownPartyIsReported(): void
    {
        $this->expectException(UnknownParty::class);

        $this->parties->ledger(ResourceReference::of('party', '9'));
    }

    public function testALineTakesTheLargestAmounts(): void
    {
        self::assertSame(1_000_000_000_000, self::entry(quantity: 1_000_000_000_000)->quantity);
        self::assertSame(1_000_000, self::entry(change: Change::LootAdded, name: 'Rope', quantity: 1_000_000)->quantity);
    }

    /**
     * @param Closure(): LedgerEntry $build
     */
    #[DataProvider('badEntries')]
    public function testALineIsChecked(Closure $build, string $message): void
    {
        $this->expectException(InvalidParty::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    /**
     * @return iterable<string, array{Closure(): LedgerEntry, string}>
     */
    public static function badEntries(): iterable
    {
        yield 'number' => [static fn (): LedgerEntry => self::entry(number: 0), 'A line of a ledger is numbered from 1; 0 is not.'];
        yield 'change' => [static fn (): LedgerEntry => self::entry(change: Change::Joined), 'A ledger keeps the moves of coins and loot; "joined" is not one.'];
        yield 'currency' => [static fn (): LedgerEntry => self::entry(subject: '1gp'), 'A currency key starts with a letter; "1gp" does not.'];
        yield 'name of coins' => [static fn (): LedgerEntry => self::entry(name: 'Gold'), 'A line of a ledger about coins has no loot name.'];
        yield 'no coin' => [static fn (): LedgerEntry => self::entry(quantity: 0), 'An amount is 1 to 1000000000000 coins; 0 is not.'];
        yield 'too many coins' => [static fn (): LedgerEntry => self::entry(quantity: 1_000_000_000_001), 'An amount is 1 to 1000000000000 coins; 1000000000001 is not.'];
        yield 'loot key' => [static fn (): LedgerEntry => self::entry(change: Change::LootGiven, subject: 'A rope', name: 'Rope'), 'The key of a loot entry must be'];
        yield 'loot without a name' => [static fn (): LedgerEntry => self::entry(change: Change::LootRemoved), 'A loot name is 1 to 100 characters'];
        yield 'no loot' => [static fn (): LedgerEntry => self::entry(change: Change::LootAdded, name: 'Rope', quantity: 0), 'A loot quantity is 1 to 1000000; 0 is not.'];
        yield 'too much loot' => [static fn (): LedgerEntry => self::entry(change: Change::LootAdded, name: 'Rope', quantity: 1_000_001), 'A loot quantity is 1 to 1000000; 1000001 is not.'];
    }

    private static function entry(int $number = 1, Change $change = Change::Deposited, string $subject = 'gp', ?string $name = null, int $quantity = 1): LedgerEntry
    {
        return new LedgerEntry(ResourceReference::of('party', '7'), $number, $change, $subject, $name, $quantity, null, null, null, new DateTimeImmutable('2026-12-26 19:00:00 UTC'));
    }

    public function testALineThatDoesNotNameAMemberIsNotMarkedErased(): void
    {
        $line = new LedgerEntry(ResourceReference::of('party', '7'), 1, Change::Deposited, 'gp', null, 5, null, null, $this->bo, new DateTimeImmutable('2026-12-26 19:00:00 UTC'));

        self::assertFalse($line->without($this->ada)->erased);
        self::assertTrue($line->without($this->bo)->without($this->ada)->erased);
    }

    /**
     * The lines, each as `number change subject name quantity member from by`, a dash for a missing value.
     *
     * @return list<string>
     */
    private function lines(?ResourceReference $party = null): array
    {
        return array_map(
            static fn (LedgerEntry $entry): string => \sprintf('%d %s %s %s %d %s %s %s%s', $entry->number, $entry->change->value, $entry->subject, $entry->name ?? '-', $entry->quantity, $entry->member?->toString() ?? '-', $entry->from?->toString() ?? '-', $entry->by?->toString() ?? '-', $entry->erased ? ' erased' : ''),
            $this->parties->ledger($party ?? $this->party),
        );
    }

    /**
     * @param list<LedgerEntry> $entries
     *
     * @return list<int>
     */
    private function numbers(array $entries): array
    {
        return array_map(static fn (LedgerEntry $entry): int => $entry->number, $entries);
    }
}

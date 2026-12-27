<?php

declare(strict_types=1);

namespace Tilttek\LuckTokensBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\LuckTokens\Exception\InvalidTokenRule;
use Tilttek\LuckTokens\Ledger\EntryType;
use Tilttek\LuckTokens\Ledger\LedgerEntry;
use Tilttek\LuckTokens\TableRules;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\DbalTokenLedger;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\DbalTokenRules;
use Tilttek\LuckTokensBundle\Tests\Unit\Fixture\Table;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheTokensOfAHolderAreNeverThoseOfAnother(): void
    {
        $ledger = new DbalTokenLedger($this->connection);
        $ledger->append(self::table('t'), 0, [self::granted('t', 1, 'ann', 'gm', 3)]);
        $ledger->append(self::table('t'), 1, [self::granted('t', 2, 'ann ', 'gm ', 5)]);

        self::assertSame([3, 5], [$ledger->balance(self::table('t'), 'fate', self::member('ann')), $ledger->balance(self::table('t'), 'fate', self::member('ann '))]);
        self::assertEquals([self::member('ann'), self::member('ann ')], $ledger->holders(self::table('t')));

        self::assertSame(1, $ledger->eraseHolder(self::member('ann '), self::member('gone')));
        self::assertSame(1, $ledger->eraseHolder(self::member('gm '), self::member('left')));

        self::assertSame(
            [['member:ann', 'member:gm'], ['member:gone', 'member:left']],
            array_map(static fn (LedgerEntry $entry): array => [$entry->holder->toString(), $entry->actor->toString()], $ledger->entries(self::table('t'))),
        );
    }

    public function testTheLedgerOfATableIsNeverThatOfAnother(): void
    {
        $ledger = new DbalTokenLedger($this->connection);
        $started = new LedgerEntry(self::table('t'), 2, 'op-2', EntryType::SessionStarted, null, self::member('gm'), 0, 0, self::member('gm'), self::at(), session: 's-1');
        $ledger->append(self::table('t'), 0, [self::granted('t', 1, 'ann', 'gm', 3), $started]);

        self::assertSame([], $ledger->entries(self::table('t ')));
        self::assertSame(0, $ledger->last(self::table('t ')));
        self::assertSame(0, $ledger->balance(self::table('t '), 'fate', self::member('ann')));
        self::assertSame([], $ledger->holders(self::table('t ')));
        self::assertSame([], $ledger->operation(self::table('t '), 'op-1'));
        self::assertFalse($ledger->hasSession(self::table('t '), 's-1'));
        $this->assertRefused(static fn () => $ledger->append(self::table('t '), 0, [self::granted('t ', 1, 'ann', 'gm', 1)]));

        self::assertCount(2, $ledger->entries(self::table('t')));
        self::assertCount(1, $ledger->operation(self::table('t'), 'op-1'));
        self::assertTrue($ledger->hasSession(self::table('t'), 's-1'));
    }

    public function testTheRulesOfATableAreNeverThoseOfAnother(): void
    {
        $store = new DbalTokenRules($this->connection);
        $store->save(Table::rules('table:t'));
        $store->save(Table::rules('table:t'));

        self::assertNull($store->rulesFor(self::table('t ')));
        $this->assertRefused(static fn () => $store->save(Table::rules('table:t ')));
        self::assertFalse($store->remove(self::table('t ')));

        self::assertInstanceOf(TableRules::class, $store->rulesFor(self::table('t')));
        self::assertTrue($store->remove(self::table('t')));
    }

    private static function granted(string $table, int $position, string $holder, string $actor, int $tokens): LedgerEntry
    {
        return new LedgerEntry(self::table($table), $position, 'op-'.$position, EntryType::Granted, 'fate', self::member($holder), $tokens, $tokens, self::member($actor), self::at());
    }

    private static function table(string $id): ResourceReference
    {
        return ResourceReference::of('table', $id);
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidTokenRule $invalidTokenRule) {
            self::assertStringContainsString('final spaces', $invalidTokenRule->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }
}

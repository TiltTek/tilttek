<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LuckTokens\Balance;
use Tilttek\LuckTokens\Event\HolderReplaced;
use Tilttek\LuckTokens\Exception\TokenRefused;
use Tilttek\LuckTokens\Ledger\EntryType;
use Tilttek\LuckTokens\Ledger\LedgerEntry;
use Tilttek\LuckTokens\LuckTokens;
use Tilttek\LuckTokens\Receipt;
use Tilttek\LuckTokens\ReplacedKind;
use Tilttek\LuckTokens\Replacement;
use Tilttek\LuckTokens\Store\InMemoryTokenLedger;
use Tilttek\LuckTokens\TableRules;
use Tilttek\LuckTokens\Tests\Unit\Fixture\BusyLedger;
use Tilttek\LuckTokens\Tests\Unit\Fixture\Table;

#[CoversClass(LuckTokens::class)]
#[CoversClass(Replacement::class)]
#[CoversClass(ReplacedKind::class)]
#[CoversClass(HolderReplaced::class)]
#[CoversClass(InMemoryTokenLedger::class)]
#[CoversClass(TokenRefused::class)]
final class ReplacementTest extends TestCase
{
    public function testEveryTokenMovesAtOnceWhetherOrNotItsKindIsTransferable(): void
    {
        $t = $this->table();
        $old = Table::ref('character:old');
        $new = Table::ref('character:new');

        $receipt = $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'swap', 'Old fell in the pit');

        self::assertSame([
            [4, 'replaced-out', 'inspiration', 'character:old', -1, 0],
            [5, 'replaced-in', 'inspiration', 'character:new', 1, 1],
            [6, 'replaced-out', 'bennies', 'character:old', 0, 0],
            [7, 'replaced-in', 'bennies', 'character:new', 0, 0],
            [8, 'replaced-out', 'fate', 'character:old', -4, 0],
            [9, 'replaced-in', 'fate', 'character:new', 4, 6],
        ], array_map(static fn (LedgerEntry $entry): array => [$entry->position, $entry->type->value, $entry->kind, $entry->holder->toString(), $entry->change, $entry->balance], $receipt->entries));
        self::assertSame(['Old fell in the pit'], array_values(array_unique(array_column($receipt->entries, 'reason'))));
        self::assertFalse($receipt->replayed);
        self::assertSame(7, array_sum(array_map(static fn (Balance $balance): int => $balance->amount, $t->tokens->balances($t->table))));

        $event = array_last($t->events->events);
        self::assertInstanceOf(HolderReplaced::class, $event);
        self::assertSame([$old, $new, $receipt->entries], [$event->from, $event->to, $event->entries]);
        self::assertSame(['inspiration' => 1, 'bennies' => 0, 'fate' => 4], $event->amounts());
    }

    public function testTheEventCountsWhatTheNewHolderReceived(): void
    {
        $t = $this->table();
        [$out, $in] = $t->tokens->replaceHolder($t->table, Table::ref('character:old'), Table::ref('character:new'), Table::gm(), 'swap')->entries;

        self::assertSame(['inspiration' => 1], new HolderReplaced($out->holder, $in->holder, [$in, $out])->amounts());
    }

    public function testThePreviewTellsWhatWouldMoveAndWritesNothing(): void
    {
        $t = $this->table();
        $preview = $t->tokens->previewReplacement($t->table, Table::ref('character:old'), Table::ref('character:new'));

        self::assertSame(['character:old', 'character:new'], [$preview->from->toString(), $preview->to->toString()]);
        self::assertSame([['inspiration', 1, 0, 1, 1], ['bennies', 0, 0, 0, 5], ['fate', 4, 2, 6, 10]], array_map(static fn (ReplacedKind $kind): array => [$kind->kind, $kind->amount, $kind->before, $kind->after, $kind->cap], $preview->kinds));
        self::assertTrue($preview->isPossible());
        self::assertSame(3, $t->ledger->last($t->table));
    }

    public function testAReplacementOverACapMovesNothingAtAll(): void
    {
        $t = $this->table();
        $old = Table::ref('character:old');
        $new = Table::ref('character:new');
        $t->tokens->grant($t->table, 'inspiration', $new, 1, Table::gm(), 'op-4');

        $preview = $t->tokens->previewReplacement($t->table, $old, $new);
        self::assertFalse($preview->isPossible());
        self::assertSame([false, true, true], array_map(static fn (ReplacedKind $kind): bool => $kind->fits(), $preview->kinds));

        $this->refused('character:new holds 1 "inspiration" of 1 at most; 1 more would go over.', static fn (): Receipt => $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'swap'));
        self::assertSame([4, 1, 4], [$t->ledger->last($t->table), $t->ledger->balance($t->table, 'inspiration', $old), $t->ledger->balance($t->table, 'fate', $old)]);
    }

    public function testTokensAboveACapLoweredSinceAreNotLost(): void
    {
        // The amount, what the new holder has, the cap.
        self::assertTrue(new ReplacedKind('fate', 4, 0, 2)->fits());
        self::assertTrue(new ReplacedKind('fate', 0, 4, 2)->fits());
        self::assertTrue(new ReplacedKind('fate', 1, 1, 2)->fits());
        self::assertFalse(new ReplacedKind('fate', 4, 1, 2)->fits());
        self::assertFalse(new ReplacedKind('fate', 1, 4, 2)->fits());

        $t = $this->table();
        $t->rules->save(TableRules::fromJson($t->table, '{"kinds": [{"key": "fate", "name": "Fate", "cap": 2}], "game_masters": ["member:gm"]}'));

        self::assertSame(4, $t->tokens->replaceHolder($t->table, Table::ref('character:old'), Table::ref('character:third'), Table::gm(), 'swap')->entries[1]->balance);
    }

    public function testTheOperationSentAgainMovesNothingMore(): void
    {
        $t = $this->table();
        $old = Table::ref('character:old');
        $new = Table::ref('character:new');
        $first = $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'swap');
        $t->tokens->grant($t->table, 'fate', $old, 1, Table::gm(), 'op-5');
        $again = $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'swap');

        self::assertTrue($again->replayed);
        self::assertSame($first->entries, $again->entries);
        self::assertSame(1, $t->ledger->balance($t->table, 'fate', $old));

        $rules = json_decode(Table::RULES, true, 8, \JSON_THROW_ON_ERROR);
        self::assertIsArray($rules);
        $t->rules->save(TableRules::fromJson($t->table, json_encode(['game_masters' => ['member:gm', 'member:other']] + $rules, \JSON_THROW_ON_ERROR)));
        $reused = 'The operation swap was done already, with other values';
        $this->refused($reused, static fn (): Receipt => $t->tokens->replaceHolder($t->table, $new, $new, Table::gm(), 'swap'));
        $this->refused($reused, static fn (): Receipt => $t->tokens->replaceHolder($t->table, $old, Table::ref('character:third'), Table::gm(), 'swap'));
        $this->refused($reused, static fn (): Receipt => $t->tokens->replaceHolder($t->table, $old, $new, Table::ref('member:other'), 'swap'));
        $this->refused('The operation op-1 was done already', static fn (): Receipt => $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'op-1'));
    }

    public function testTheOneReplacedReceivesNothingMoreAtTheStartOfASession(): void
    {
        $t = $this->table();
        $old = Table::ref('character:old');
        $new = Table::ref('character:new');
        $t->tokens->replaceHolder($t->table, $old, $new, Table::gm(), 'swap');

        self::assertEquals([$new], $t->ledger->holders($t->table));
        $t->tokens->startSession($t->table, 's-1', [], Table::gm(), 'start-1');
        self::assertSame([0, 3], [$t->ledger->balance($t->table, 'bennies', $old), $t->ledger->balance($t->table, 'bennies', $new)]);

        $t->tokens->grant($t->table, 'fate', $old, 1, Table::gm(), 'back');
        self::assertEquals([$old, $new], $t->ledger->holders($t->table), 'Given tokens again, the character is back, in its first place.');
    }

    public function testAMemberErasedStaysReplacedUnderTheirPseudonym(): void
    {
        $t = $this->table();
        $new = Table::ref('character:new');
        $t->tokens->replaceHolder($t->table, Table::ref('character:old'), $new, Table::gm(), 'swap');
        $t->tokens->eraseHolder(Table::ref('character:old'));

        self::assertEquals([$new], $t->ledger->holders($t->table));
    }

    public function testWhatAReplacementRefuses(): void
    {
        $t = $this->table();
        $old = Table::ref('character:old');
        $new = Table::ref('character:new');
        $replace = static fn (string $from, string $to, string $actor): object => $t->tokens->replaceHolder($t->table, Table::ref($from), Table::ref($to), Table::ref($actor), 'swap');

        $this->refused('Only a game master of the table replaces a holder; character:old is not one.', static fn (): Receipt => $replace('character:old', 'character:new', 'character:old'));
        $this->refused('character:old cannot replace themselves.', static fn (): Receipt => $replace('character:old', 'character:old', 'member:gm'));
        $this->refused('character:odl has no tokens to move: the ledger does not name them, or they were replaced already.', static fn (): Receipt => $replace('character:odl', 'character:new', 'member:gm'));
        $this->refused('character:old cannot replace themselves.', static fn (): Replacement => $t->tokens->previewReplacement($t->table, $old, $old));
        $this->refused('The table table:9 has no rules for its tokens.', static fn (): Replacement => $t->tokens->previewReplacement(Table::ref('table:9'), $old, $new));

        $replace('character:old', 'character:new', 'member:gm');
        $t->rules->save(TableRules::fromJson($t->table, '{"kinds": [], "game_masters": ["member:gm"]}'));
        $this->refused('character:new has no tokens to move', static fn (): Replacement => $t->tokens->previewReplacement($t->table, $new, $old));
        $this->refused('character:old has no tokens to move', static fn (): Replacement => $t->tokens->previewReplacement($t->table, $old, $new));
    }

    public function testATokenSpentMeanwhileIsNotMoved(): void
    {
        $ledger = new BusyLedger();
        $t = $this->table($ledger);
        $ledger->others = [static fn (): Receipt => new Table($ledger->inner)->tokens->spend($t->table, 'fate', Table::ref('character:old'), 1, Table::gm(), 'meanwhile')];

        $t->tokens->replaceHolder($t->table, Table::ref('character:old'), Table::ref('character:new'), Table::gm(), 'swap');

        self::assertSame([0, 5], [$ledger->inner->balance($t->table, 'fate', Table::ref('character:old')), $ledger->inner->balance($t->table, 'fate', Table::ref('character:new'))]);
        self::assertCount(6, $ledger->inner->operation($t->table, 'swap'));
        self::assertSame(EntryType::ReplacedOut, $ledger->inner->entries($t->table)[4]->type);
    }

    /**
     * The old character has 1 inspiration and 4 fate, the new one 2 fate.
     */
    private function table(InMemoryTokenLedger|BusyLedger $ledger = new InMemoryTokenLedger()): Table
    {
        $t = new Table($ledger);
        $t->tokens->grant($t->table, 'inspiration', Table::ref('character:old'), 1, Table::gm(), 'op-1');
        $t->tokens->grant($t->table, 'fate', Table::ref('character:old'), 4, Table::gm(), 'op-2');
        $t->tokens->grant($t->table, 'fate', Table::ref('character:new'), 2, Table::gm(), 'op-3');

        return $t;
    }

    /**
     * @param callable(): mixed $operation
     */
    private function refused(string $message, callable $operation): void
    {
        try {
            $operation();
        } catch (TokenRefused $tokenRefused) {
            self::assertStringContainsString($message, $tokenRefused->getMessage());

            return;
        }

        self::fail('Not refused: '.$message);
    }
}

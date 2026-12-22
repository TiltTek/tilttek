<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Tests\Unit\Luck;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LuckTokens\Event\LuckShifted;
use Tilttek\LuckTokens\Exception\TokenRefused;
use Tilttek\LuckTokens\Ledger\EntryType;
use Tilttek\LuckTokens\Ledger\LedgerEntry;
use Tilttek\LuckTokens\Luck\LuckZone;
use Tilttek\LuckTokens\Luck\Roll;
use Tilttek\LuckTokens\LuckTokens;
use Tilttek\LuckTokens\Receipt;
use Tilttek\LuckTokens\TableRules;
use Tilttek\LuckTokens\Tests\Unit\Fixture\Table;

/**
 * The rolls counted by `LuckTokens::adjust()`, on a table whose `luck` is granted by the game masters, `karma` by
 * anyone, and `fate` never follows the rolls.
 */
#[CoversClass(LuckTokens::class)]
#[CoversClass(LuckShifted::class)]
#[CoversClass(TokenRefused::class)]
final class AdjustTest extends TestCase
{
    private Table $t;

    protected function setUp(): void
    {
        $this->t = new Table();
        $this->rules(3);
    }

    public function testASeriesOfRollsIsExplainedByTheLedger(): void
    {
        $ana = Table::ref('member:ana');

        foreach ([6, 5, 3, 6, 6, 1] as $index => $result) {
            $this->t->tokens->adjust($this->t->table, 'luck', $ana, new Roll($result, 1, 6), Table::gm(), 'roll-'.$index, 'Attack');
        }

        self::assertSame([
            ['thirds', 'high', 1, 1, 1],
            ['thirds', 'high', 1, 1, 2],
            ['thirds', 'middle', 0, 0, 2],
            ['thirds', 'high', 1, 1, 3],
            ['thirds', 'high', 1, 0, 3],
            ['thirds', 'low', -1, -1, 2],
        ], array_map(static fn (LedgerEntry $entry): array => [$entry->luck?->rule, $entry->luck?->zone->value, $entry->luck?->asked, $entry->change, $entry->balance], $this->t->tokens->log($this->t->table, $ana)));
        self::assertSame(2, $this->t->tokens->balance($this->t->table, 'luck', $ana));

        self::assertCount(6, $this->t->events->events);
        $last = $this->t->events->events[5];
        self::assertInstanceOf(LuckShifted::class, $last);
        self::assertSame([-1, EntryType::Adjusted, 'Attack', null], [$last->change(), $last->entry->type, $last->entry->reason, $last->entry->session]);
    }

    public function testABadRollWithoutTokensTakesNothing(): void
    {
        $receipt = $this->roll(1, 'roll-1');

        self::assertSame([0, 0, LuckZone::Low, -1], [$receipt->balance(), $receipt->entries[0]->change, $receipt->entries[0]->luck?->zone, $receipt->entries[0]->luck?->asked]);
    }

    public function testABalanceAboveACapLoweredSinceIsNotCutDownByARoll(): void
    {
        foreach (range(1, 3) as $index) {
            $this->roll(6, 'roll-'.$index);
        }

        $this->rules(1);

        self::assertSame(3, $this->roll(6, 'roll-4')->balance());
        self::assertSame(3, $this->roll(3, 'roll-5')->balance());
        self::assertSame(2, $this->roll(1, 'roll-6')->balance());
    }

    public function testARollSentAgainIsCountedOnceEvenAfterTheRuleChanged(): void
    {
        $first = $this->roll(6, 'roll-1');
        $this->rules(3, 'other');
        $again = $this->roll(6, 'roll-1');

        self::assertTrue($again->replayed);
        self::assertSame($first->entries, $again->entries);
        self::assertCount(1, $this->t->events->events);

        foreach ([new Roll(5, 1, 6), new Roll(6, 0, 6), new Roll(6, 1, 8)] as $other) {
            $this->assertRefused('The operation roll-1 was done already, with other values', fn (): Receipt => $this->t->tokens->adjust($this->t->table, 'luck', Table::ref('member:ana'), $other, Table::gm(), 'roll-1'));
        }
    }

    public function testARollIsCountedByWhoeverMayGrantTheTokens(): void
    {
        $ana = Table::ref('member:ana');
        $bo = Table::ref('member:bo');
        $roll = new Roll(6, 1, 6);

        $this->assertRefused('Only a game master of the table counts the rolls for "luck"; member:ana is not one.', fn (): Receipt => $this->t->tokens->adjust($this->t->table, 'luck', $ana, $roll, $ana, 'op-1'));
        $this->assertRefused('member:bo does not hold the tokens of member:ana', fn (): Receipt => $this->t->tokens->adjust($this->t->table, 'karma', $ana, $roll, $bo, 'op-2'));
        $this->assertRefused('The token "fate" does not follow the rolls: its kind has no evolving luck.', fn (): Receipt => $this->t->tokens->adjust($this->t->table, 'fate', $ana, $roll, Table::gm(), 'op-3'));
        self::assertSame([], $this->t->tokens->log($this->t->table));

        self::assertSame(1, $this->t->tokens->adjust($this->t->table, 'karma', $ana, $roll, $ana, 'op-4')->balance());
        self::assertSame(2, $this->t->tokens->adjust($this->t->table, 'karma', $ana, $roll, Table::gm(), 'op-5')->balance());
    }

    private function roll(int $result, string $operation): Receipt
    {
        return $this->t->tokens->adjust($this->t->table, 'luck', Table::ref('member:ana'), new Roll($result, 1, 6), Table::gm(), $operation);
    }

    private function rules(int $cap, string $rule = 'thirds'): void
    {
        $this->t->rules->save(TableRules::fromArray($this->t->table, [
            'kinds' => [
                ['key' => 'luck', 'name' => 'Luck', 'cap' => $cap, 'evolving_luck' => ['rule' => $rule]],
                ['key' => 'karma', 'name' => 'Karma', 'cap' => 3, 'grants' => 'anyone', 'evolving_luck' => ['rule' => 'thirds']],
                ['key' => 'fate', 'name' => 'Fate points', 'cap' => 3],
            ],
            'game_masters' => ['member:gm'],
        ]));
    }

    /**
     * @param Closure(): mixed $operation
     */
    private function assertRefused(string $message, Closure $operation): void
    {
        try {
            $operation();
            self::fail('The operation is refused.');
        } catch (TokenRefused $tokenRefused) {
            self::assertStringContainsString($message, $tokenRefused->getMessage());
        }
    }
}

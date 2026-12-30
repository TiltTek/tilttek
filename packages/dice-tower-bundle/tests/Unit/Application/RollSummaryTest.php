<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Tilttek\DiceTowerBundle\Application\RollSummary;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\GroupedRolls;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

/**
 * @phpstan-import-type Instruction from RollSummary
 */
#[CoversClass(RollSummary::class)]
final class RollSummaryTest extends TestCase
{
    public function testARecordedRollIsSummedUpInstructionByInstruction(): void
    {
        $roll = new Tower()->dice->rollReplayable('4d6kh3+1; 2d{coin}');
        $summary = RollSummary::of($roll->result());
        $result = $roll->result();

        self::assertCount(2, $summary);
        self::assertSame(['4d6kh3+1', $result[0]['total']], [$summary[0]['expression'], $summary[0]['total']]);
        self::assertSame($result[0]['output'], $summary[0]['output']);
        self::assertCount(1, $summary[0]['sets']);
        self::assertSame(['4d6kh3', null], [$summary[0]['sets'][0]['notation'], $summary[0]['sets'][0]['die']]);
        self::assertCount(4, $summary[0]['sets'][0]['dice']);
        self::assertSame([true, true, true, false], array_map(static fn (array $die): bool => $die['kept'], $this->sorted($summary[0]['sets'][0]['dice'])));
        self::assertSame($result[0]['total'], 1 + array_sum(array_map(static fn (array $die): int => $die['kept'] ? $die['value'] : 0, $summary[0]['sets'][0]['dice'])));
        self::assertSame(['2d{coin}', 'coin'], [$summary[1]['sets'][0]['notation'], $summary[1]['sets'][0]['die']]);
        self::assertSame([], array_diff(array_map(static fn (array $die): ?string => $die['face'], $summary[1]['sets'][0]['dice']), ['heads', 'tails']));
        self::assertSame([null, null, null, null], array_map(static fn (array $die): ?string => $die['face'], $summary[0]['sets'][0]['dice']));
    }

    public function testWhatHasNotTheShapeOfTheJournalIsSkipped(): void
    {
        self::assertSame([], RollSummary::of([]));
        self::assertSame([['expression' => '', 'total' => null, 'output' => '', 'sets' => [], 'partial' => false]], RollSummary::of([['expression' => 3, 'total' => '7', 'output' => 1.5, 'detail' => 'dice']]));
        self::assertSame(['x', 2], RollSummary::of([['output' => ['x', 1.5, null, 2]]])[0]['output']);
        self::assertSame('fire', RollSummary::of([['output' => 'fire']])[0]['output']);
        self::assertSame(
            [['notation' => '', 'die' => null, 'dice' => [['value' => 3, 'face' => null, 'kept' => false]], 'group' => null, 'place' => null, 'totals' => false]],
            RollSummary::of([['detail' => ['type' => 'dice', 'notation' => 4, 'dice' => ['no', ['value' => '2'], ['value' => 3, 'face' => 5, 'kept' => 'yes']]]]])[0]['sets'],
        );
        self::assertSame([], RollSummary::of([['detail' => ['type' => 'dice', 'dice' => 'none']]])[0]['sets']);
        self::assertSame([], RollSummary::of([['detail' => ['type' => 'list', 'dice' => [['type' => 'dice', 'dice' => [['value' => 1]]]]]]])[0]['sets']);
    }

    public function testNestedSetsAreFoundAndEachInstructionKeepsItsOwn(): void
    {
        $set = static fn (string $notation, int $value): array => ['type' => 'dice', 'notation' => $notation, 'dice' => [['value' => $value, 'face' => null, 'kept' => true]]];
        $summary = RollSummary::of([
            ['detail' => ['type' => 'operation', 'parts' => [$set('1d6', 4), ['type' => 'operation', 'parts' => [$set('1d{coin}', 1)]]]]],
            ['detail' => $set('1d8', 5)],
        ]);

        self::assertSame(['1d6', '1d{coin}'], array_column($summary[0]['sets'], 'notation'));
        self::assertSame([null, 'coin'], array_column($summary[0]['sets'], 'die'));
        self::assertSame(['1d8'], array_column($summary[1]['sets'], 'notation'));
    }

    public function testTheReadingIsBounded(): void
    {
        $node = ['type' => 'dice', 'notation' => 'deep', 'dice' => [['value' => 1]]];
        $atTheLimit = $node;

        for ($level = 1; $level < RollSummary::DEPTH; ++$level) {
            $atTheLimit = ['part' => $atTheLimit];
        }

        self::assertSame(['deep'], array_column(RollSummary::of([['detail' => $atTheLimit]])[0]['sets'], 'notation'));
        self::assertFalse(RollSummary::of([['detail' => $atTheLimit]])[0]['partial']);
        $tooDeep = RollSummary::of([['detail' => ['part' => $atTheLimit]], ['detail' => $node]]);
        self::assertSame([[], true], [$tooDeep[0]['sets'], $tooDeep[0]['partial']]);
        self::assertSame([['deep'], false], [array_column($tooDeep[1]['sets'], 'notation'), $tooDeep[1]['partial']]);

        $many = array_fill(0, RollSummary::DICE - 1, ['value' => 2, 'kept' => true]);
        $summary = RollSummary::of([
            ['detail' => ['type' => 'dice', 'notation' => 'a', 'dice' => $many]],
            ['detail' => ['type' => 'dice', 'notation' => 'b', 'dice' => [['value' => 3], ['value' => 4]]]],
            ['detail' => ['type' => 'dice', 'notation' => 'c', 'dice' => [['value' => 5], ['value' => 6]]]],
        ]);

        self::assertCount(RollSummary::DICE - 1, $summary[0]['sets'][0]['dice']);
        self::assertSame([3], array_column($summary[1]['sets'][0]['dice'], 'value'));
        self::assertSame([], $summary[2]['sets'][0]['dice']);
        self::assertSame([false, true, true], array_column($summary, 'partial'));
    }

    public function testADetailDeeperThanTheReadingIsSaidPartialOnlyWhenItMayHideDice(): void
    {
        $under = static function (array $node): array {
            for ($level = 0; $level < RollSummary::DEPTH; ++$level) {
                $node = ['part' => $node];
            }

            return RollSummary::of([['detail' => $node]])[0];
        };

        self::assertFalse($under(['type' => 'constant', 'value' => 1])['partial']);
        self::assertTrue($under(['type' => 'operation', 'value' => 2, 'left' => []])['partial']);
        self::assertTrue($under(['type' => 'dice', 'dice' => []])['partial']);
    }

    public function testADetailCutStaysPartialAfterALeafAsDeep(): void
    {
        $node = ['left' => ['type' => 'dice', 'dice' => []], 'right' => ['type' => 'constant', 'value' => 1]];

        for ($level = 1; $level < RollSummary::DEPTH; ++$level) {
            $node = ['part' => $node];
        }

        self::assertTrue(RollSummary::of([['detail' => $node]])[0]['partial']);
    }

    public function testTheExpressionsOfAGroupAreReadAsDeepAsTheRest(): void
    {
        $summary = static function (int $above): array {
            $node = ['type' => 'dice', 'notation' => 'group', 'dice' => [['value' => 1]], 'parts' => ['expression-1' => ['type' => 'dice', 'notation' => 'part', 'value' => 1, 'dice' => [['value' => 1]]]]];

            for ($level = 0; $level < $above; ++$level) {
                $node = ['part' => $node];
            }

            $summary = RollSummary::of([['detail' => $node]])[0];

            return [array_column($summary['sets'], 'notation'), $summary['partial']];
        };

        self::assertSame([['group', 'part'], false], $summary(RollSummary::DEPTH - 3));
        self::assertSame([['group'], true], $summary(RollSummary::DEPTH - 2));
    }

    public function testARollOfManyAdditionsKeepsItsDice(): void
    {
        $summary = RollSummary::of(new Tower()->dice->rollReplayable('1d6'.str_repeat('+1', 100))->result());

        self::assertCount(1, $summary[0]['sets']);
        self::assertCount(1, $summary[0]['sets'][0]['dice']);
        self::assertFalse($summary[0]['partial']);
    }

    /**
     * @param Instruction $expected
     */
    #[DataProviderExternal(GroupedRolls::class, 'summaries')]
    public function testTheSetsOfAGroupSayWhichTotalTheyMade(string $notation, array $expected): void
    {
        $sets = RollSummary::of(new Tower()->dice->rollReplayable($notation)->result())[0]['sets'];

        foreach (['group', 'place', 'totals'] as $link) {
            self::assertSame(array_column($expected['sets'], $link), array_column($sets, $link));
        }
    }

    public function testTheTotalsOfASortedGroupAreListedInTheOrderOfItsExpressions(): void
    {
        $roll = new Tower()->dice->rollReplayable('{1d4, 2d8+3, 7, -1d6}kh1sd')->result();
        $sets = RollSummary::of($roll)[0]['sets'];
        $sums = array_map(static fn (array $set): int => array_sum(array_column($set['dice'], 'value')), \array_slice($sets, 1));

        self::assertSame([$sums[0], $sums[1] + 3, 7, -$sums[2]], array_column($sets[0]['dice'], 'value'));
        self::assertSame([0, 1, 3], array_column(\array_slice($sets, 1), 'place'));
    }

    /**
     * @param list<array<string, mixed>>          $totals
     * @param array<string, array<string, mixed>> $parts
     * @param list<int>                           $values
     */
    #[DataProvider('totals')]
    public function testEachTotalIsFoundByWhatItsExpressionGave(array $totals, array $parts, array $values): void
    {
        $sets = RollSummary::of([['detail' => ['type' => 'dice', 'notation' => '{a, b, c}', 'dice' => $totals, 'parts' => $parts]]])[0]['sets'];

        self::assertSame($values, array_column($sets[0]['dice'], 'value'));
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>, array<string, array<string, mixed>>, list<int>}>
     */
    public static function totals(): iterable
    {
        $total = static fn (int $value, int ...$rolls): array => ['value' => $value, 'kept' => true, 'rolls' => [] === $rolls ? [$value] : $rolls];

        yield 'sorted' => [[$total(9), $total(5), $total(2)], ['expression-1' => ['value' => 5], 'expression-2' => ['value' => 2], 'expression-3' => ['value' => 9]], [5, 2, 9]];
        yield 'transformed' => [[$total(12, 2), $total(11, 1)], ['expression-1' => ['value' => 1], 'expression-2' => ['value' => 2]], [11, 12]];
        yield 'a reference' => [[$total(9), $total(7), $total(5)], ['expression-1' => ['output' => 5], 'expression-2' => ['value' => 9, 'output' => 7], 'expression-3' => ['value' => 7]], [5, 9, 7]];
        yield 'one that says nothing, sorted' => [[$total(9), $total(5)], ['expression-1' => ['type' => 'branch'], 'expression-2' => ['value' => 9]], [5, 9]];
        yield 'one that says nothing, in order' => [[$total(5), $total(6, 5)], ['expression-1' => ['type' => 'branch'], 'expression-2' => ['value' => 5]], [5, 6]];
        yield 'without the rolls' => [[['value' => 9], ['value' => 5]], ['expression-1' => ['value' => 5], 'expression-2' => ['value' => 9]], [5, 9]];
        yield 'with no roll' => [[['value' => 9, 'rolls' => []], ['value' => 5, 'rolls' => []]], ['expression-1' => ['value' => 5], 'expression-2' => ['value' => 9]], [5, 9]];
        yield 'a total that says nothing' => [[$total(9), []], ['expression-1' => ['value' => 5], 'expression-2' => ['value' => 9]], [9]];
        yield 'more expressions than totals' => [[$total(9), $total(5)], ['expression-1' => ['value' => 5], 'expression-2' => ['value' => 9], 'expression-3' => ['value' => 1]], [9, 5]];
    }

    /**
     * @param list<array{value: int, face: ?string, kept: bool}> $dice
     *
     * @return list<array{value: int, face: ?string, kept: bool}>
     */
    private function sorted(array $dice): array
    {
        usort($dice, static fn (array $a, array $b): int => [$b['kept'], $b['value']] <=> [$a['kept'], $a['value']]);

        return $dice;
    }
}

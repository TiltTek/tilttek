<?php

declare(strict_types=1);

namespace Tilttek\ScoreSheets\Tests\Unit\Operation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\ScoreSheets\Exception\InvalidEntry;
use Tilttek\ScoreSheets\Exception\InvalidSheet;
use Tilttek\ScoreSheets\Operation\Operation;
use Tilttek\ScoreSheets\Operation\Operations;
use Tilttek\ScoreSheets\Operation\TrimmedMean;
use Tilttek\ScoreSheets\Scoring\Step;

#[CoversClass(TrimmedMean::class)]
#[CoversClass(Operations::class)]
#[CoversClass(Step::class)]
final class TrimmedMeanTest extends TestCase
{
    private const array JURY = ['j1', 'j2', 'j3', 'j4', 'j5'];

    /**
     * @param list<int> $marks
     */
    private function step(array $marks, int $drop = 1, int $scale = 100): Step
    {
        return new TrimmedMean(self::JURY, $drop, $scale)->apply('costume', [array_combine(self::JURY, $marks)])[0];
    }

    public function testTheLowestAndTheHighestMarkAreSetAsideAndShown(): void
    {
        self::assertSame([
            'category' => 'costume',
            'operation' => 'trimmed_mean',
            'operands' => ['j1' => 4, 'j2' => 7, 'j3' => 8, 'j4' => 8, 'j5' => 10, '#sum' => 23, '#count' => 3, '#scale' => 100],
            'value' => 767,
            'dropped' => ['j1', 'j5'],
        ], $this->step([4, 7, 8, 8, 10])->toArray());
    }

    public function testOnlyOneOfTwoEqualMarksIsSetAside(): void
    {
        $low = $this->step([7, 7, 8, 8, 10]);
        $high = $this->step([10, 7, 8, 7, 10]);

        self::assertSame(767, $low->value);
        self::assertSame(['j1', 'j5'], $low->dropped);
        self::assertSame(833, $high->value);
        self::assertSame(['j2', 'j5'], $high->dropped);
    }

    public function testTheMarksAreSetAsideWhateverTheirPlaceOnTheSheet(): void
    {
        self::assertSame(['j2', 'j3'], $this->step([8, 10, 4, 7, 8])->dropped);
        self::assertSame(767, $this->step([8, 10, 4, 7, 8])->value);
    }

    /**
     * @return iterable<string, array{list<int>, int, int, int}>
     */
    public static function roundings(): iterable
    {
        yield 'a third down' => [[0, 2, 2, 3, 9], 1, 1, 2];
        yield 'two thirds up' => [[0, 2, 3, 3, 9], 1, 1, 3];
        yield 'a third down in tenths' => [[0, 2, 2, 3, 9], 1, 10, 23];
        yield 'a half up' => [[1, 2, 3, 9], 1, 1, 3];
        yield 'a quarter in tenths, half up' => [[0, 2, 2, 2, 3, 9], 1, 10, 23];
        yield 'a negative half away from zero' => [[-9, -3, -2, 0], 1, 1, -3];
        yield 'a negative third toward zero' => [[-9, -3, -2, -2, 0], 1, 100, -233];
        yield 'a negative two thirds away from zero' => [[-9, -3, -3, -2, 0], 1, 1, -3];
        yield 'a negative mean below half' => [[-9, -2, -1, -1, 0], 1, 1, -1];
        yield 'nothing set aside' => [[1, 2, 3, 4, 5], 0, 1, 3];
        yield 'two at each end' => [[1, 2, 7, 4, 5], 2, 1000, 4000];
        yield 'exact' => [[5, 6, 6, 6, 6], 1, 10_000, 60_000];
    }

    /**
     * @param list<int> $marks
     */
    #[DataProvider('roundings')]
    public function testTheMeanIsScaledThenRoundedHalfAwayFromZero(array $marks, int $drop, int $scale, int $value): void
    {
        $jury = array_map(static fn (int $place): string => 'j'.$place, array_keys($marks));

        self::assertSame($value, new TrimmedMean($jury, $drop, $scale)->apply('costume', [array_combine($jury, $marks)])[0]->value);
    }

    public function testEveryParticipantHasItsOwnStep(): void
    {
        $steps = new TrimmedMean(['a', 'b', 'c'])->apply('costume', [3 => ['a' => 1, 'b' => 5, 'c' => 9], 7 => ['a' => 9, 'b' => 2, 'c' => 3]]);

        self::assertSame([3 => 5, 7 => 3], array_map(static fn (Step $step): int => $step->value, $steps));
        self::assertSame(['a', 'b'], $steps[7]->dropped);
    }

    public function testNothingSetAsideWritesNoDroppedKey(): void
    {
        self::assertArrayNotHasKey('dropped', $this->step([1, 2, 3, 4, 5], 0)->toArray());
        self::assertSame([], $this->step([1, 2, 3, 4, 5], 0)->dropped);
    }

    public function testATrimmedMeanReadsItsMarksAndGoesToAnArrayAndBack(): void
    {
        $mean = new TrimmedMean(self::JURY, 2, 10);
        $array = ['type' => 'trimmed_mean', 'of' => self::JURY, 'drop' => 2, 'scale' => 10];

        self::assertSame(self::JURY, $mean->reads());
        self::assertSame($array, $mean->toArray());
        self::assertEquals($mean, Operations::fromArray($array));
        self::assertEquals(new TrimmedMean(['a', 'b', 'c']), Operations::fromArray(['type' => 'trimmed_mean', 'of' => ['a', 'b', 'c']]));
    }

    /**
     * @return iterable<string, array{callable(): Operation, string}>
     */
    public static function refused(): iterable
    {
        yield 'none' => [static fn (): Operation => new TrimmedMean([]), 'A trimmed mean reads 1 to 16 categories.'];
        yield 'twice the same mark' => [static fn (): Operation => new TrimmedMean(['a', 'b', 'a']), 'A trimmed mean reads each mark once.'];
        yield 'none kept' => [static fn (): Operation => new TrimmedMean(['a', 'b']), 'A trimmed mean of 2 marks sets aside 0 to 0 at each end.'];
        yield 'none kept of five' => [static fn (): Operation => new TrimmedMean(self::JURY, 3), 'A trimmed mean of 5 marks sets aside 0 to 2 at each end.'];
        yield 'negative' => [static fn (): Operation => new TrimmedMean(self::JURY, -1), 'A trimmed mean of 5 marks sets aside 0 to 2 at each end.'];
        yield 'scale not a power of ten' => [static fn (): Operation => new TrimmedMean(self::JURY, 1, 2), 'The scale of a trimmed mean is 1, 10, 100, 1000 or 10000.'];
        yield 'scale too large' => [static fn (): Operation => new TrimmedMean(self::JURY, 1, 100_000), 'The scale of a trimmed mean is 1, 10, 100, 1000 or 10000.'];
        yield 'scale of zero' => [static fn (): Operation => new TrimmedMean(self::JURY, 1, 0), 'The scale of a trimmed mean is 1, 10, 100, 1000 or 10000.'];
        yield 'drop not an integer' => [static fn (): Operation => Operations::fromArray(['type' => 'trimmed_mean', 'of' => self::JURY, 'drop' => '1']), 'The field "drop" of the operation is missing or of the wrong type.'];
        yield 'scale not an integer' => [static fn (): Operation => Operations::fromArray(['type' => 'trimmed_mean', 'of' => self::JURY, 'scale' => 1.0]), 'The field "scale" of the operation is missing or of the wrong type.'];
    }

    /**
     * @param callable(): Operation $make
     */
    #[DataProvider('refused')]
    public function testADeclarationOutOfBoundsIsRefused(callable $make, string $message): void
    {
        $this->expectExceptionObject(InvalidSheet::because($message));

        $make();
    }

    public function testAMeanTooLargeToScaleIsRefused(): void
    {
        $this->expectExceptionObject(InvalidEntry::because('The category "costume" is too large to compute.'));

        new TrimmedMean(['a', 'b', 'c'], 1, 10_000)->apply('costume', [['a' => 0, 'b' => \PHP_INT_MAX >> 4, 'c' => \PHP_INT_MAX]]);
    }

    public function testASumTooLargeIsRefused(): void
    {
        $this->expectExceptionObject(InvalidEntry::because('The category "costume" is too large to compute.'));

        new TrimmedMean(['a', 'b', 'c', 'd'], 1)->apply('costume', [['a' => 0, 'b' => \PHP_INT_MAX, 'c' => \PHP_INT_MAX, 'd' => \PHP_INT_MAX]]);
    }
}

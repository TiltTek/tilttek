<?php

declare(strict_types=1);

namespace Tilttek\ScoreSheets\Operation;

use Tilttek\ScoreSheets\Arithmetic;
use Tilttek\ScoreSheets\Exception\InvalidSheet;
use Tilttek\ScoreSheets\Scoring\Step;

/**
 * The mean of a jury's marks once the lowest and the highest are set aside — as many at each end —, times a scale so
 * that decimals survive as an integer: 23/3 at a scale of 100 is 767. Among equal marks, the one declared first is set
 * aside at the low end, the one declared last at the high end; the step keeps every mark and names those set aside.
 */
final readonly class TrimmedMean implements Operation
{
    /** @var non-empty-list<string> */
    public array $of;

    /**
     * @param list<string> $of    the marks, one category each
     * @param int          $drop  the marks set aside at each end
     * @param int          $scale 1, 10, 100, 1000 or 10000: the value is the mean in units, tenths, hundredths…
     *
     * @throws InvalidSheet when it reads no category or more than 16, reads one twice, sets aside so many that none
     *                      is kept, or the scale is not a power of ten up to 10000
     */
    public function __construct(
        array $of,
        public int $drop = 1,
        public int $scale = 1,
    ) {
        $this->of = Operations::categories($of, 'A trimmed mean');

        if (\count(array_unique($this->of)) !== \count($this->of)) {
            throw InvalidSheet::because('A trimmed mean reads each mark once.');
        }

        if ($drop < 0 || 2 * $drop >= \count($this->of)) {
            throw InvalidSheet::because(\sprintf('A trimmed mean of %d marks sets aside 0 to %d at each end.', \count($this->of), intdiv(\count($this->of) - 1, 2)));
        }

        if (!\in_array($scale, [1, 10, 100, 1000, 10_000], true)) {
            throw InvalidSheet::because('The scale of a trimmed mean is 1, 10, 100, 1000 or 10000.');
        }
    }

    public function reads(): array
    {
        return $this->of;
    }

    public function apply(string $category, array $table): array
    {
        $steps = [];
        $kept = \count($this->of) - 2 * $this->drop;
        $places = array_flip($this->of);

        foreach ($table as $participant => $values) {
            $operands = [];

            foreach ($this->of as $key) {
                $operands[$key] = $values[$key];
            }

            // Sorting by mark, then by declared place, decides which of equal marks is set aside.
            $order = $this->of;
            usort($order, static fn (string $left, string $right): int => [$operands[$left], $places[$left]] <=> [$operands[$right], $places[$right]]);
            $dropped = [...\array_slice($order, 0, $this->drop), ...\array_slice($order, \count($order) - $this->drop)];
            $sum = 0;

            foreach (array_diff($this->of, $dropped) as $key) {
                $sum = Arithmetic::add($sum, $operands[$key], $category);
            }

            $value = $this->roundedQuotient(Arithmetic::multiply($sum, $this->scale, $category), $kept);
            $steps[$participant] = new Step($category, 'trimmed_mean', [...$operands, '#sum' => $sum, '#count' => $kept, '#scale' => $this->scale], $value, array_values(array_intersect($this->of, $dropped)));
        }

        return $steps;
    }

    public function toArray(): array
    {
        return ['type' => 'trimmed_mean', 'of' => $this->of, 'drop' => $this->drop, 'scale' => $this->scale];
    }

    /**
     * The quotient rounded half away from zero, as a spreadsheet rounds a mark: 7.665 is 7.67 and -7.665 is -7.67.
     */
    private function roundedQuotient(int $dividend, int $divisor): int
    {
        // Twice the remainder, divided toward zero, is one in the direction of the sign from half the divisor on.
        return intdiv($dividend, $divisor) + intdiv(2 * ($dividend % $divisor), $divisor);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * Rolls added up by kind of die, the fewest faces first.
 */
final readonly class DiceSummary
{
    /**
     * @param list<DieTally> $dice
     */
    private function __construct(public array $dice)
    {
    }

    /**
     * @param iterable<Roll> $rolls
     */
    public static function of(iterable $rolls): self
    {
        /** @var array<int, array{int, int, int, int}> $sums rolls, total, highest and lowest, by faces */
        $sums = [];

        foreach ($rolls as $roll) {
            [$count, $total, $highest, $lowest] = $sums[$roll->faces] ?? [0, 0, 0, 0];
            $sums[$roll->faces] = [
                $count + 1,
                $total + $roll->result,
                $highest + ($roll->result === $roll->faces ? 1 : 0),
                $lowest + (1 === $roll->result ? 1 : 0),
            ];
        }

        ksort($sums);
        $dice = [];

        foreach ($sums as $faces => [$count, $total, $highest, $lowest]) {
            $dice[] = new DieTally($faces, $count, $total, $highest, $lowest);
        }

        return new self($dice);
    }

    public function rolls(): int
    {
        return array_sum(array_map(static fn (DieTally $tally): int => $tally->rolls, $this->dice));
    }

    public function die(int $faces): ?DieTally
    {
        foreach ($this->dice as $tally) {
            if ($tally->faces === $faces) {
                return $tally;
            }
        }

        return null;
    }
}

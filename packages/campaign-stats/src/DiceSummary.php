<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * Rolls added up by kind of die, the fewest faces first.
 */
final readonly class DiceSummary
{
    /**
     * The fewest players who rolled a kind of die for the table's tally of it to be shown: below three, a player who
     * takes their own rolls away reads another's alone.
     */
    public const int TABLE_MIN_PLAYERS = 3;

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

    /**
     * The table's dice, shown to every player: a kind of die is left out when fewer than three players rolled it, or
     * one player rolled more than half of it, since its tally would tell that player's luck — the dominance and
     * threshold rules of statistical disclosure control.
     *
     * @param iterable<Roll> $rolls
     */
    public static function ofTable(iterable $rolls): self
    {
        /** @var array<int, array<int|string, int>> $byPlayer rolls of each player, by faces */
        $byPlayer = [];
        $all = [];

        foreach ($rolls as $roll) {
            $byPlayer[$roll->faces][$roll->player] ??= 0;
            ++$byPlayer[$roll->faces][$roll->player];
            $all[] = $roll;
        }

        $shared = array_filter(
            $byPlayer,
            static fn (array $players): bool => \count($players) >= self::TABLE_MIN_PLAYERS && 2 * max($players) <= array_sum($players),
        );

        return self::of(array_filter($all, static fn (Roll $roll): bool => isset($shared[$roll->faces])));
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

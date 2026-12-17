<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability;

use InvalidArgumentException;

/**
 * Every pair of named dice rolled against each other, to find the intransitive ones: A (2, 2, 4, 4, 9, 9) beats
 * B (1, 1, 6, 6, 8, 8), B beats C (3, 3, 5, 5, 7, 7) and C beats A, each in 20 rolls out of 36, though all three have a
 * mean of 5 — the best die depends on the other's.
 */
final readonly class Duels
{
    /**
     * @param array<array-key, Distribution> $dice by name, at least two; a numeric name is an integer key, as PHP
     *                                             makes it
     *
     * @throws InvalidArgumentException when fewer than two dice are given
     */
    public function __construct(
        public array $dice,
    ) {
        if (\count($dice) < 2) {
            throw new InvalidArgumentException(\sprintf('A duel takes two dice or more; %d given.', \count($dice)));
        }
    }

    /**
     * @throws InvalidArgumentException when a name is not among the dice
     */
    public function versus(string $first, string $second): Versus
    {
        return new Versus($this->die($first), $this->die($second));
    }

    /**
     * Whether the first die rolls higher than the second more often than lower: a tie counts for neither, as a half
     * victory to each would.
     *
     * @throws InvalidArgumentException when a name is not among the dice
     */
    public function beats(string $first, string $second): bool
    {
        $versus = $this->versus($first, $second);

        return $versus->first->compare($versus->second) > 0;
    }

    /**
     * A cycle of dice each beating the next, the last beating the first — `['A', 'B', 'C']`: the shortest through the
     * first die, in the given order, that is in one; null when the dice can be ranked.
     *
     * @return ?list<string>
     */
    public function cycle(): ?array
    {
        // A numeric name is an integer key: brought back to the string it was given as.
        $names = array_map(strval(...), array_keys($this->dice));
        $beats = [];

        foreach ($names as $first) {
            foreach ($names as $second) {
                $beats[$first][$second] = $first !== $second && $this->beats($first, $second);
            }
        }

        foreach ($names as $start) {
            $cycle = $this->shortestCycle($start, $names, $beats);

            if (null !== $cycle) {
                return $cycle;
            }
        }

        return null;
    }

    public function isIntransitive(): bool
    {
        return null !== $this->cycle();
    }

    /**
     * The shortest way back to a die through the dice it beats, by a breadth-first search.
     *
     * @param list<string>                       $names
     * @param array<string, array<string, bool>> $beats
     *
     * @return ?list<string>
     */
    private function shortestCycle(string $start, array $names, array $beats): ?array
    {
        $paths = [[$start]];
        $reached = [];

        while ([] !== $paths) {
            $next = [];

            foreach ($paths as $path) {
                foreach ($names as $name) {
                    if (!$beats[$path[\count($path) - 1]][$name]) {
                        continue;
                    }

                    if ($name === $start) {
                        return $path;
                    }

                    if (!\in_array($name, $reached, true)) {
                        $reached[] = $name;
                        $next[] = [...$path, $name];
                    }
                }
            }

            $paths = $next;
        }

        return null;
    }

    /**
     * @throws InvalidArgumentException when the name is not among the dice
     */
    private function die(string $name): Distribution
    {
        return $this->dice[$name] ?? throw new InvalidArgumentException(\sprintf('No die is named "%s" among the duels.', $name));
    }
}

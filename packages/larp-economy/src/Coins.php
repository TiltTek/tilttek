<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

/**
 * A handful of coins, counted by coin code: what a purse shows, or what a player hands over. It holds no value of its
 * own; its coin system gives it one.
 */
final readonly class Coins
{
    /**
     * @param array<string, int> $counts how many of each coin, by code, none below zero
     */
    public function __construct(
        public array $counts,
    ) {
        foreach ($counts as $code => $count) {
            if ($count < 0) {
                throw InvalidLarpEconomy::because(\sprintf('A handful holds no fewer than zero coins; it holds %d "%s".', $count, $code));
            }
        }
    }

    /**
     * How many of the coin the handful holds, 0 for a coin it does not name.
     */
    public function count(string $code): int
    {
        return $this->counts[$code] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return $this->counts;
    }
}

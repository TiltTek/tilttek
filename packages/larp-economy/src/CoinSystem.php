<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Currency;
use Tilttek\Points\Exception\InvalidPoints;
use Tilttek\Points\Movement;

/**
 * The coins of a LARP, as a display of one whole base unit kept in a currency of tilttek/points: 1 to 10 coins of
 * distinct values, the smallest worth 1, each a whole multiple of the next smaller one, so that every amount has one
 * reading in the fewest coins.
 */
final readonly class CoinSystem
{
    public const int MAX_DENOMINATIONS = 10;

    /**
     * @var list<Denomination> from the largest to the smallest
     */
    public array $denominations;

    public function __construct(
        public string $currency,
        Denomination ...$denominations,
    ) {
        try {
            Currency::checkCode($currency);
        } catch (InvalidPoints $invalidPoints) {
            throw InvalidLarpEconomy::because($invalidPoints->getMessage(), $invalidPoints);
        }

        $count = \count($denominations);

        if ($count < 1 || $count > self::MAX_DENOMINATIONS) {
            throw InvalidLarpEconomy::because(\sprintf('A coin system has 1 to %d coins; this one has %d.', self::MAX_DENOMINATIONS, $count));
        }

        usort($denominations, static fn (Denomination $a, Denomination $b): int => $b->value <=> $a->value);
        $codes = [];

        foreach ($denominations as $index => $denomination) {
            if (isset($codes[$denomination->code])) {
                throw InvalidLarpEconomy::because(\sprintf('Two coins are named "%s".', $denomination->code));
            }

            $codes[$denomination->code] = $denomination->code;
            $smaller = $denominations[$index + 1] ?? null;

            if ($smaller instanceof Denomination && ($denomination->value === $smaller->value || 0 !== $denomination->value % $smaller->value)) {
                throw InvalidLarpEconomy::because(\sprintf('Each coin is a whole multiple of the next smaller one, a different value; "%s" (%d) is not one of "%s" (%d).', $denomination->code, $denomination->value, $smaller->code, $smaller->value));
            }
        }

        $smallest = $denominations[$count - 1];

        if (1 !== $smallest->value) {
            throw InvalidLarpEconomy::because(\sprintf('The smallest coin is worth 1 base unit; "%s" is worth %d.', $smallest->code, $smallest->value));
        }

        $this->denominations = $denominations;
    }

    /**
     * Reads the form `toArray()` writes: the currency, and the coins with their values.
     *
     * @param array<mixed> $system
     */
    public static function fromArray(array $system): self
    {
        $currency = $system['currency'] ?? null;
        $coins = $system['coins'] ?? null;

        if (!\is_string($currency) || !\is_array($coins) || 2 !== \count($system)) {
            throw InvalidLarpEconomy::because('A coin system is read from a "currency" code and a "coins" map of codes to values, nothing else.');
        }

        $denominations = [];

        foreach ($coins as $code => $value) {
            if (!\is_string($code) || !\is_int($value)) {
                throw InvalidLarpEconomy::because('The coins of a system map each code to a whole value.');
            }

            $denominations[] = new Denomination($code, $value);
        }

        return new self($currency, ...$denominations);
    }

    /**
     * @return array{currency: string, coins: array<string, int>}
     */
    public function toArray(): array
    {
        $coins = [];

        foreach ($this->denominations as $denomination) {
            $coins[$denomination->code] = $denomination->value;
        }

        return ['currency' => $this->currency, 'coins' => $coins];
    }

    /**
     * The amount in the fewest coins, from the largest: every coin of the system is named, 0 when none is needed.
     */
    public function split(int $amount): Coins
    {
        if ($amount < 0 || $amount > Movement::MAX_AMOUNT) {
            throw InvalidLarpEconomy::because(\sprintf('An amount of coins is 0 to %d base units; %d is not one.', Movement::MAX_AMOUNT, $amount));
        }

        $counts = [];

        foreach ($this->denominations as $denomination) {
            $counts[$denomination->code] = intdiv($amount, $denomination->value);
            $amount %= $denomination->value;
        }

        return new Coins($counts);
    }

    /**
     * What the handful is worth in base units; every coin it names belongs to the system.
     */
    public function value(Coins $coins): int
    {
        $values = $this->toArray()['coins'];
        $total = 0;

        foreach ($coins->counts as $code => $count) {
            $value = $values[$code] ?? throw InvalidLarpEconomy::because(\sprintf('The coin system has no coin "%s".', $code));

            if ($count > intdiv(Movement::MAX_AMOUNT - $total, $value)) {
                throw InvalidLarpEconomy::because(\sprintf('A handful is worth at most %d base units.', Movement::MAX_AMOUNT));
            }

            $total += $count * $value;
        }

        return $total;
    }
}

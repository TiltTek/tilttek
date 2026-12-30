<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter;

use Tilttek\Dice\Expression\Pool;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\Internal\Check;

/**
 * The attribute values of the rules: the attributes of the system they fill, in order, and how — a roll for each, a
 * roll per attribute dealt at random, a fixed array dealt at random, or a budget of points spent at random.
 */
final readonly class Stats
{
    /** The most attributes the rules fill. */
    public const int MAX_ATTRIBUTES = 32;

    /** The largest value of a fixed array, either way from zero. */
    public const int MAX_VALUE = 1_000_000;

    /** The most times the stats are rolled to reach the minimum total. */
    public const int MAX_ATTEMPTS = 1_000;

    /** The roll in the canonical notation of `tilttek/dice`, `4d6kh3`, or null for a method that rolls nothing. */
    public ?string $roll;

    private ?Pool $pool;

    /**
     * @param list<string> $attributes   the keys of the system's attributes, `str`, each once
     * @param ?string      $roll         the roll of each value, for the methods `each` and `rolled-array`
     * @param list<int>    $values       the fixed values, one per attribute, for the method `array`
     * @param ?int         $minimumTotal the sum under which every value is rolled again, for the methods `each` and
     *                                   `rolled-array`
     * @param ?PointBuy    $pointBuy     the budget and the cost of each value, for the method `point-buy`
     *
     * @throws InvalidRules
     */
    public function __construct(
        public StatMethod $method,
        public array $attributes,
        ?string $roll = null,
        public array $values = [],
        public ?int $minimumTotal = null,
        public ?PointBuy $pointBuy = null,
    ) {
        if ([] === $attributes || \count($attributes) > self::MAX_ATTRIBUTES) {
            throw InvalidRules::because(\sprintf('The stats fill 1 to %d attributes.', self::MAX_ATTRIBUTES));
        }

        foreach ($attributes as $attribute) {
            Check::key($attribute, 'an attribute');
        }

        if (\count(array_unique($attributes)) !== \count($attributes)) {
            throw InvalidRules::because('The stats name each attribute once.');
        }

        $this->checkMinimumTotal($method, $minimumTotal);

        if (StatMethod::PointBuy === $method || $pointBuy instanceof PointBuy) {
            $this->checkPointBuy($method, $roll, $values, $pointBuy);
            $this->roll = null;
            $this->pool = null;

            return;
        }

        if (StatMethod::Array === $method) {
            $this->array($roll, $values);
            $this->roll = null;
            $this->pool = null;

            return;
        }

        if (null === $roll || [] !== $values) {
            throw InvalidRules::because(\sprintf('The stats rolled by the method "%s" have a roll and no fixed values.', $method->value));
        }

        [$this->roll, $this->pool] = Check::dice($roll, 'the stats');
    }

    /**
     * The roll of each value, ready for `tilttek/dice`.
     *
     * @throws InvalidRules for a fixed array and for bought values, which have none
     */
    public function pool(): Pool
    {
        return $this->pool ?? throw InvalidRules::because(StatMethod::Array === $this->method ? 'The stats of a fixed array have no roll.' : 'The stats bought with points have no roll.');
    }

    /**
     * The budget and the costs, ready to spend.
     *
     * @throws InvalidRules for the other methods, which have none
     */
    public function budget(): PointBuy
    {
        return $this->pointBuy ?? throw InvalidRules::because(\sprintf('The stats of the method "%s" have no budget.', $this->method->value));
    }

    /**
     * @throws InvalidRules
     */
    private function checkMinimumTotal(StatMethod $method, ?int $minimumTotal): void
    {
        if (null === $minimumTotal) {
            return;
        }

        if (!\in_array($method, [StatMethod::Each, StatMethod::RolledArray], true)) {
            throw InvalidRules::because(\sprintf('The stats of the method "%s" have no minimum total: only rolled ones do.', $method->value));
        }

        $bound = self::MAX_ATTRIBUTES * self::MAX_VALUE;

        if ($minimumTotal < -$bound || $minimumTotal > $bound) {
            throw InvalidRules::because(\sprintf('The minimum total of the stats lies from %d to %d.', -$bound, $bound));
        }
    }

    /**
     * @param list<int> $values
     *
     * @throws InvalidRules
     */
    private function checkPointBuy(StatMethod $method, ?string $roll, array $values, ?PointBuy $pointBuy): void
    {
        if (StatMethod::PointBuy !== $method) {
            throw InvalidRules::because(\sprintf('The stats of the method "%s" have no budget.', $method->value));
        }

        if (!$pointBuy instanceof PointBuy || null !== $roll || [] !== $values) {
            throw InvalidRules::because('The stats bought with points have a budget and costs, no roll and no fixed values.');
        }

        if ($pointBuy->costs[$pointBuy->lowest] * \count($this->attributes) > $pointBuy->budget) {
            throw InvalidRules::because(\sprintf('The budget of %d does not pay the lowest value, %d, for each attribute.', $pointBuy->budget, $pointBuy->lowest));
        }
    }

    /**
     * @param list<int> $values
     *
     * @throws InvalidRules
     */
    private function array(?string $roll, array $values): void
    {
        if (null !== $roll || \count($values) !== \count($this->attributes)) {
            throw InvalidRules::because('The stats of a fixed array have no roll, and one value per attribute.');
        }

        foreach ($values as $value) {
            if (abs($value) > self::MAX_VALUE) {
                throw InvalidRules::because(\sprintf('A value of the stats lies from %d to %d.', -self::MAX_VALUE, self::MAX_VALUE));
            }
        }
    }
}

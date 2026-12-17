<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Event;

use InvalidArgumentException;
use Override;
use Tilttek\Dice\Expression\Comparator;
use Tilttek\Dice\Expression\Comparison;

/**
 * How many different values the dice show, compared with a number — the occupancy problem: the sun, the moon and the
 * star all gathered in four throws of a die that bears each symbol twice, or every face of a d6 seen in ten throws.
 */
final readonly class Distinct implements Event
{
    /**
     * @throws InvalidArgumentException when the number of values is negative
     */
    public function __construct(
        public Comparator $comparator,
        public int $values,
    ) {
        if ($values < 0) {
            throw new InvalidArgumentException(\sprintf('An event counts zero values or more; %d is not.', $values));
        }
    }

    public static function atLeast(int $values): self
    {
        return new self(Comparator::GreaterOrEqual, $values);
    }

    public static function atMost(int $values): self
    {
        return new self(Comparator::LessOrEqual, $values);
    }

    public static function exactly(int $values): self
    {
        return new self(Comparator::Equal, $values);
    }

    #[Override]
    public function matches(Faces $faces): bool
    {
        return new Comparison($this->comparator, $this->values)->matches($faces->distinct());
    }
}

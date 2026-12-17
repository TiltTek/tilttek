<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * Something a character buys with the experience of a track: a skill, a spell, a trait, at a cost per rank, up to a
 * number of ranks, once the purchases it requires are held.
 */
final readonly class Purchase
{
    public const int MAX_COST = 1_000_000;

    public const int MAX_RANKS = 100;

    public const int MAX_REQUIRES = 20;

    /**
     * @param list<string> $requires the purchases a first rank needs, by name
     *
     * @throws InvalidProgression when a name is malformed, the cost is out of 0 to `MAX_COST`, the ranks out of 1 to
     *                            `MAX_RANKS`, or there are more than `MAX_REQUIRES` requirements or one twice
     */
    public function __construct(
        public string $name,
        public int $cost,
        public int $maxRanks = 1,
        public array $requires = [],
    ) {
        Names::check($name, 'purchase');

        if ($cost < 0 || $cost > self::MAX_COST) {
            throw InvalidProgression::because(\sprintf('The cost of purchase "%s" is 0 to %d.', $name, self::MAX_COST));
        }

        if ($maxRanks < 1 || $maxRanks > self::MAX_RANKS) {
            throw InvalidProgression::because(\sprintf('Purchase "%s" has 1 to %d ranks.', $name, self::MAX_RANKS));
        }

        if (\count($requires) > self::MAX_REQUIRES || \count(array_unique($requires)) !== \count($requires)) {
            throw InvalidProgression::because(\sprintf('Purchase "%s" requires %d other purchases at most, each once.', $name, self::MAX_REQUIRES));
        }

        foreach ($requires as $required) {
            Names::check($required, 'purchase');
        }
    }
}

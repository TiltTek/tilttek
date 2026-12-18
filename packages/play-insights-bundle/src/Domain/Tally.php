<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Domain;

use Tilttek\PlayInsightsBundle\Domain\Exception\InvalidTally;

/**
 * How many times a key was counted on one day, the day written `Y-m-d` in the configured time zone.
 */
final readonly class Tally
{
    public function __construct(
        public TallyKey $key,
        public string $day,
        public int $count,
    ) {
        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
            throw InvalidTally::because(\sprintf('"%s" is not a day written Y-m-d', $day));
        }

        if ($count < 0) {
            throw InvalidTally::because(\sprintf('a count is never negative, %d is', $count));
        }
    }
}

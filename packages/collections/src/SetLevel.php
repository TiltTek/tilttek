<?php

declare(strict_types=1);

namespace Tilttek\Collections;

use Tilttek\Collections\Exception\InvalidCollection;

/**
 * A level a set is redone at — the member gives up one copy of every item of it to reach the next —, with the rewards
 * that level declares.
 */
final readonly class SetLevel
{
    /**
     * @param list<Reward> $rewards
     */
    public function __construct(
        public int $number,
        public array $rewards = [],
    ) {
        if ($number < 1 || $number > ItemSet::MAX_LEVELS) {
            throw InvalidCollection::because(\sprintf('A set is redone at levels 1 to %d; %d is not.', ItemSet::MAX_LEVELS, $number));
        }

        if (\count($rewards) > ItemSet::MAX_REWARDS) {
            throw InvalidCollection::because(\sprintf('The level %d declares at most %d rewards.', $number, ItemSet::MAX_REWARDS));
        }
    }
}

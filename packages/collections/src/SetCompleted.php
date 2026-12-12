<?php

declare(strict_types=1);

namespace Tilttek\Collections;

/**
 * What is told when a member completes a set, or its foil set, for the first time: the set, with the rewards it
 * declares, and when.
 */
final readonly class SetCompleted
{
    public function __construct(
        public ItemSet $set,
        public SetCompletion $completion,
    ) {
    }

    /**
     * The rewards of what was completed: the foil rewards of the set for its foil set, its rewards otherwise.
     *
     * @return list<Reward>
     */
    public function rewards(): array
    {
        return $this->completion->foil ? $this->set->foilRewards : $this->set->rewards;
    }
}

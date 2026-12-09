<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Phil\Poll\Result;

/**
 * The count of a public vote: the result of phil/poll, and the votes left out — a badge's votes after its first one,
 * and the votes no longer on the ballot.
 */
final readonly class PublicVoteResult
{
    public function __construct(
        public Result $result,
        public int $repeated,
        public int $offBallot,
    ) {
    }

    /**
     * The entries in first place, several when they are tied; none before the first vote.
     *
     * @return list<string>
     */
    public function winners(): array
    {
        return $this->result->winners();
    }
}

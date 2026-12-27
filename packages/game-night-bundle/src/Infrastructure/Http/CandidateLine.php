<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

/**
 * A game proposed to the vote. Nobody reads who voted for it, only how many did.
 *
 * @internal
 */
final readonly class CandidateLine
{
    /**
     * @param int  $percent its share of the votes, 0 to 100
     * @param bool $leads   whether no game has more votes
     * @param bool $own     whether the viewer voted for it
     */
    public function __construct(
        public string $id,
        public string $title,
        public int $votes,
        public int $percent,
        public bool $leads,
        public bool $own,
    ) {
    }
}

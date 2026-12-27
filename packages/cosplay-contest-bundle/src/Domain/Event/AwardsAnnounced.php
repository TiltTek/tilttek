<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Event;

use Tilttek\CosplayContest\Award;

/**
 * The awards can be read by everybody.
 */
final readonly class AwardsAnnounced
{
    /**
     * @param list<Award> $awards
     */
    public function __construct(
        public string $contest,
        public array $awards,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

use Phil\MatchmakingBundle\Domain\PartnerMatch;
use Tilttek\LookingForGroup\TableDetails;

/**
 * One post a search found: the listing as the searcher may see it, without its author nor exact place, its details,
 * and the minutes of the week both can play when both gave an availability.
 */
final readonly class TableMatch
{
    public function __construct(
        public PartnerMatch $listing,
        public TableDetails $details,
        public ?int $overlapMinutes,
    ) {
    }
}

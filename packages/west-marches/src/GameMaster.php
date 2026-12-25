<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * A member of the group of game masters of a campaign. The world belongs to the group, never to one of them; a game
 * master who steps back stays on record, inactive, since the reports name them.
 */
final readonly class GameMaster
{
    /**
     * @throws InvalidWestMarches when an identifier is out of its shape
     */
    public function __construct(
        public string $campaign,
        public string $member,
        public bool $active = true,
    ) {
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($member, 'a member');
    }
}

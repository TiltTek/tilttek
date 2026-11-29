<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Event;

use Tilttek\CharacterRetirement\Fate;

/**
 * A character's story ended in a campaign: its sheet is frozen and its ending kept, private to its owner and the game
 * master.
 */
final readonly class CharacterEnded implements EndingEventInterface
{
    public function __construct(
        public string $ending,
        public string $sheet,
        public string $campaign,
        public Fate $fate,
    ) {
    }
}

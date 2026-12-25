<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;

/**
 * One region of the shared map as a perspective sees it: the players only ever get the regions found, without their
 * secret.
 */
final readonly class MapRegion
{
    /**
     * @param string|null            $secret       for the game masters only
     * @param string|null            $discoveredBy the outing that found it first
     * @param DateTimeImmutable|null $discoveredAt when that outing was played
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $description,
        public ?string $secret,
        public ?string $discoveredBy,
        public ?DateTimeImmutable $discoveredAt,
    ) {
    }

    public function isDiscovered(): bool
    {
        return null !== $this->discoveredBy;
    }
}

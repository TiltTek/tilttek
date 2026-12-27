<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameNightBundle\Application\Contract\VenueDirectory;

/**
 * The venues written in the configuration, for a club or a store that has a few.
 */
final readonly class ConfiguredVenues implements VenueDirectory
{
    /**
     * @param array<string, string> $venues their names by identifier
     */
    public function __construct(
        private array $venues = [],
    ) {
    }

    #[Override]
    public function names(array $venues): array
    {
        return array_intersect_key($this->venues, array_flip($venues));
    }

    #[Override]
    public function open(): array
    {
        return $this->venues;
    }
}

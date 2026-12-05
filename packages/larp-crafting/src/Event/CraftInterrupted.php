<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Event;

/**
 * A craft under way was interrupted: its ingredients are lost. It names identifiers only: read the craft from
 * its store.
 */
final readonly class CraftInterrupted
{
    public function __construct(
        public string $holder,
        public string $recipe,
        public string $key,
    ) {
    }
}

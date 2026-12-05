<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Event;

/**
 * A craft started: its ingredients are taken, its items come once it is ready, at once for a craft that
 * takes no time. It names identifiers only: read the craft from its store.
 */
final readonly class CraftStarted
{
    public function __construct(
        public string $holder,
        public string $recipe,
        public string $key,
    ) {
    }
}

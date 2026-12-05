<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Event;

/**
 * A craft finished: its items are given. It names identifiers only: read the craft from its store.
 */
final readonly class CraftFinished
{
    public function __construct(
        public string $holder,
        public string $recipe,
        public string $key,
    ) {
    }
}

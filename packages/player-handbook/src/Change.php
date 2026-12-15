<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

/**
 * A section that changed for a player: its title is the one they read now, or the last one they read if it is gone.
 */
final readonly class Change
{
    public function __construct(
        public ChangeKind $kind,
        public string $key,
        public string $title,
    ) {
    }
}

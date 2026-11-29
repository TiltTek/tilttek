<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Event;

use Tilttek\CharacterRetirement\Change;

/**
 * The cause, the epitaph or the visibility of an ending changed.
 */
final readonly class EndingChanged implements EndingEventInterface
{
    public function __construct(
        public string $ending,
        public string $sheet,
        public Change $change,
    ) {
    }
}

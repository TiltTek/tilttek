<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Event;

/**
 * A character came back — raised from the dead, out of retirement, found —: its ending left the memorial, and the
 * character goes on from its sheet.
 */
final readonly class CharacterReturned implements EndingEventInterface
{
    public function __construct(
        public string $ending,
        public string $sheet,
    ) {
    }
}

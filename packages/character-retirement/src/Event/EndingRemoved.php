<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Event;

/**
 * An ending was erased, with its frozen sheet, its cause and its epitaph.
 */
final readonly class EndingRemoved implements EndingEventInterface
{
    public function __construct(
        public string $ending,
        public string $sheet,
    ) {
    }
}

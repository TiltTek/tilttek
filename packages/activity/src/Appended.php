<?php

declare(strict_types=1);

namespace Tilttek\Activity;

/**
 * What recording or cancelling did: the entry, whether it is new or was already in the journal under the same
 * idempotency key, and whether its member is in play — when not, no observer was told of it.
 */
final readonly class Appended
{
    public function __construct(
        public Entry $entry,
        public bool $new,
        public bool $inPlay = true,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

/**
 * A badge the application recognised: its stable identifier, the same whatever code was scanned, and the member who
 * holds it when the application knows them, so that nobody votes for their own entry.
 */
final readonly class Badge
{
    public function __construct(
        public string $id,
        public ?string $holder = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * Which draft the game master applied, at which version, and when.
 */
final readonly class Application
{
    public function __construct(
        public string $draft,
        public int $version,
        public ResourceReference $by,
        public DateTimeImmutable $at,
    ) {
    }
}

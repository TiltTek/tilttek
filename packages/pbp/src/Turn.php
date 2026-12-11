<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;

/**
 * Whose turn it is in a scene played in order, since when, and by when the table expects their post.
 */
final readonly class Turn
{
    public function __construct(
        public string $member,
        public DateTimeImmutable $since,
        public DateTimeImmutable $dueAt,
    ) {
    }

    public function isLate(DateTimeImmutable $now): bool
    {
        return $now > $this->dueAt;
    }
}

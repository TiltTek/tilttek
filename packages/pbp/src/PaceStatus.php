<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;

/**
 * Where one player stands against the pace of the table.
 *
 * @param DateTimeImmutable|null $lastPostAt their last post in the game, null before their first
 * @param DateTimeImmutable|null $dueAt      when their next post is expected, null while no open scene waits for them
 * @param bool                   $absent     whether a declared absence covers the moment asked about
 */
final readonly class PaceStatus
{
    public function __construct(
        public string $member,
        public ?DateTimeImmutable $lastPostAt,
        public ?DateTimeImmutable $dueAt,
        public bool $absent,
        public bool $late,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use DateTimeImmutable;

/**
 * A participant as the gates saw them: how many times they came in, whether they are still inside, and when they
 * last came in.
 */
final readonly class Presence
{
    public function __construct(
        public Participant $participant,
        public int $entries,
        public bool $inside,
        public ?DateTimeImmutable $lastEntryAt,
    ) {
    }
}

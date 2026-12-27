<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use DateTimeImmutable;

/**
 * A participant as the gates saw them: how many times they came in, whether they are still inside, and when they
 * last came in. To verify, the order of their scans is not certain — an exit scanned offline and synchronised after their
 * return —: they may be on the site whatever `inside` says, until their next scan made online.
 */
final readonly class Presence
{
    public function __construct(
        public Participant $participant,
        public int $entries,
        public bool $inside,
        public ?DateTimeImmutable $lastEntryAt,
        public bool $toVerify = false,
    ) {
    }

    /**
     * Whether the safety list holds them: inside, or to verify.
     */
    public function mayBeOnSite(): bool
    {
        return $this->inside || $this->toVerify;
    }
}

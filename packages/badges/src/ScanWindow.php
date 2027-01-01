<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateTimeImmutable;
use Tilttek\Badges\Exception\InvalidBadge;

/**
 * When the code of a badge handed out in person is accepted: from `since`, included, to `until`, excluded. The revision
 * replaces a code that got out: under the next one, the code already printed is unknown.
 */
final readonly class ScanWindow
{
    public function __construct(
        public DateTimeImmutable $since,
        public DateTimeImmutable $until,
        public int $revision = 1,
    ) {
        if ($until <= $since) {
            throw InvalidBadge::because('The dates of a scan code end after they start.');
        }

        if ($revision < 1) {
            throw InvalidBadge::because(\sprintf('The revision of a scan code starts at 1; %d is not one.', $revision));
        }
    }

    public function contains(DateTimeImmutable $at): bool
    {
        return $at >= $this->since && $at < $this->until;
    }
}

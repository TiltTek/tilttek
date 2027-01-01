<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * What a scan code brought to a member: the badge, the award they hold, and whether this scan made it — false when they
 * held the badge already.
 */
final readonly class Scanned
{
    public function __construct(
        public Badge $badge,
        public Award $award,
        public bool $first,
    ) {
    }
}

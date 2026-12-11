<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Override;

/**
 * The observer that records the set of a badge each time the projection awards one, after telling the observer the
 * application had: the completion of the set follows the badge that completes it. A failure leaves the notice due, and
 * the projection tells it again; `tilttek/sets` records a completion once.
 *
 * An award made by hand is told to no observer: the application calls `BadgeSets::record()` after it.
 */
final readonly class SetRecorder implements AwardObserver
{
    public function __construct(
        private BadgeSets $sets,
        private ?AwardObserver $next = null,
    ) {
    }

    #[Override]
    public function awarded(Award $award, Badge $badge): void
    {
        $this->next?->awarded($award, $badge);

        if (null !== $badge->set && $badge->isPublished()) {
            $this->sets->record($award->member, $badge->set);
        }
    }

    #[Override]
    public function revoked(Award $award, Badge $badge): void
    {
        // A completion is never taken back: the set has nothing to record.
        $this->next?->revoked($award, $badge);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Celebrations\Tests\Unit\Fixture;

use Override;
use Tilttek\Badges\Award;
use Tilttek\Badges\AwardObserver;
use Tilttek\Badges\Badge;
use Tilttek\Celebrations\Achievement;
use Tilttek\Celebrations\Celebrations;

/**
 * The listener `doc/celebrating.md` gives for the badges of `tilttek/badges`: change both together.
 */
final readonly class CelebrateBadges implements AwardObserver
{
    public function __construct(
        private Celebrations $celebrations,
    ) {
    }

    #[Override]
    public function awarded(Award $award, Badge $badge): void
    {
        $this->celebrations->receive(new Achievement(
            $award->member,
            'badges',
            'badge',
            'badge.'.$award->badge,
            $award->occurrence(),
            $award->awardedAt,
        ));
    }

    #[Override]
    public function revoked(Award $award, Badge $badge): void
    {
        $this->celebrations->withdraw($award->member, 'badges', $award->occurrence());
    }
}

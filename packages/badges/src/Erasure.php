<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;

/**
 * What erasing a member removed: their awards, the contributions of their activity, their profile — the badges shown,
 * the showcase, the title — and the consents they gave to other applications.
 */
final readonly class Erasure
{
    /**
     * The reference that stands for an erased member, as in `tilttek/points`, `tilttek/exchange` and
     * `tilttek/referrals`.
     */
    public const string ERASED = 'erased:member';

    public function __construct(
        public int $awards,
        public int $contributions,
        public int $grants,
        public bool $profile,
    ) {
    }

    public static function erasedMember(): ResourceReference
    {
        return ResourceReference::fromString(self::ERASED);
    }
}

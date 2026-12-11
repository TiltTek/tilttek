<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Sets\Reward;
use Tilttek\Sets\Tier;

/**
 * A set of badges completed together — the site's, a season's, a convention's —, as `tilttek/sets` keeps it: its
 * badges are those of the catalog that name it, and a change of them takes a new version, so that a completion earned
 * before stays. An additional set — new content, an event — does not count in the completion of the catalog.
 */
final readonly class BadgeSet
{
    /**
     * @param list<Tier>   $tiers   the steps before or beyond the completion, as `tilttek/sets` declares them
     * @param list<Reward> $rewards what the completion of the set declares, for the application to grant
     */
    public function __construct(
        public string $code,
        public int $version = 1,
        public bool $additional = false,
        public array $tiers = [],
        public array $rewards = [],
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $code)) {
            throw InvalidBadge::because(\sprintf('"%s" is not a set code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $code));
        }
    }
}

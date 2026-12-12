<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * Two friends' badges side by side, each badge one of those its holder shows: those both show, those only the member
 * shows, and those only the friend shows, in the catalog's order.
 */
final readonly class Comparison
{
    /**
     * @param list<Badge> $both
     * @param list<Badge> $mine
     * @param list<Badge> $theirs
     */
    public function __construct(
        public array $both = [],
        public array $mine = [],
        public array $theirs = [],
    ) {
    }
}

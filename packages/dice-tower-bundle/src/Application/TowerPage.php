<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application;

/**
 * The entries of a tower after a position, the earliest first, and whether others follow them: a viewer who missed more
 * asks again after the last one.
 */
final readonly class TowerPage
{
    /**
     * @param list<TowerEntry> $entries
     */
    public function __construct(
        public array $entries,
        public bool $more,
    ) {
    }
}

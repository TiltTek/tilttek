<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * How rare a badge is: how many of the members active over the period hold it, out of how many, and — once both reach
 * the minimums of the scale — the share in percent, to one decimal, with its label.
 */
final readonly class Rarity
{
    public function __construct(
        public string $badge,
        public int $holders,
        public int $members,
        public ?float $percent = null,
        public ?string $label = null,
    ) {
    }

    /**
     * Whether the share may be shown: below the minimums, it would tell who holds the badge.
     */
    public function isShown(): bool
    {
        return null !== $this->percent;
    }
}

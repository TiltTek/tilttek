<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use DateTimeImmutable;

/**
 * The card of one item a craft gave, to print and hand to the player: its serial number, the item and its tags, the
 * craft it came from, when it expires, and the code the staff checks.
 */
final readonly class ItemCard
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $serial,
        public string $item,
        public array $tags,
        public string $craft,
        public ?DateTimeImmutable $expiresAt,
        public string $code,
    ) {
    }
}

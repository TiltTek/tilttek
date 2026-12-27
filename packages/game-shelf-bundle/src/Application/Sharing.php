<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;

/**
 * What a member shows of their shelf, and to whom: the shelf, the wishlist, and the games they can bring to a night.
 */
final readonly class Sharing
{
    public function __construct(
        private GameShelves $shelves,
        private ShelfRegistry $registry,
    ) {
    }

    /**
     * @throws InvalidShelf  when the member is not an identifier
     * @throws ShelfConflict when the shelf changed under each attempt
     */
    public function share(string $member, Visibility $shelf, Visibility $wishlist, bool $nights): void
    {
        // The two are written apart: a failure between them never leaves games shown that the member just took back.
        if (!$nights) {
            $this->registry->showAtNights($member, false);
        }

        // The shelf is kept before a yes, even empty: the choice for the nights is written on it.
        Attempts::run(fn (): mixed => $this->shelves->share($member, $shelf, $wishlist));

        if ($nights) {
            $this->registry->showAtNights($member, true);
        }
    }
}

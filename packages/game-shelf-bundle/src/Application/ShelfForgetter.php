<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameShelf\Contract\ShelfObserver;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Event\CopyRemoved;
use Tilttek\GameShelf\Event\CopyWithdrawnFromTrade;
use Tilttek\GameShelf\Event\WishWithdrawn;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;

/**
 * Removes the shelf of a member with all it holds, then tells what left it, as if the member had taken it off piece by
 * piece: a trade service or a stock reminder drops its part.
 */
final readonly class ShelfForgetter
{
    public function __construct(
        private ShelfStore $store,
        private ShelfRegistry $registry,
        private ShelfObserver $observer,
    ) {
    }

    /**
     * @return bool whether the member had a shelf
     *
     * @throws InvalidShelf  when the member is not an identifier
     * @throws ShelfConflict when the shelf changed under each attempt
     */
    public function forget(string $member): bool
    {
        // The library checks the shape of the identifier where a shelf is made.
        new Shelf($member);
        $removed = Attempts::run(function () use ($member): ?Shelf {
            $shelf = $this->store->shelf($member);

            if (0 === $shelf->version) {
                return null;
            }

            $this->registry->delete($shelf);

            return $shelf;
        });

        if (!$removed instanceof Shelf) {
            return false;
        }

        foreach ($removed->copies() as $copy) {
            if ($copy->has(CopyStatus::ForTrade)) {
                $this->observer->notify(new CopyWithdrawnFromTrade($member, $copy->id, $copy->game));
            }

            $this->observer->notify(new CopyRemoved($member, $copy->id, $copy->game));
        }

        foreach ($removed->wishes() as $wish) {
            $this->observer->notify(new WishWithdrawn($member, $wish->game));
        }

        return true;
    }
}

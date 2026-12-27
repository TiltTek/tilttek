<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Exception\ShelfRefused;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Wish;

/**
 * Moves a wish by one place among those of its level, which is the order a wishlist is read in.
 */
final readonly class WishOrder
{
    public function __construct(
        private GameShelves $shelves,
    ) {
    }

    /**
     * One place up; the first of its level stays there.
     *
     * @throws InvalidShelf  when the member is not an identifier
     * @throws ShelfRefused  when the game is not wished
     * @throws ShelfConflict when the shelf changed since it was read
     */
    public function up(string $member, string $game): void
    {
        $other = $this->neighbour($member, $game, -1);

        if (null !== $other) {
            $this->shelves->moveWishBefore($member, $game, $other);
        }
    }

    /**
     * One place down; the last of its level stays there.
     *
     * @throws InvalidShelf  when the member is not an identifier
     * @throws ShelfRefused  when the game is not wished
     * @throws ShelfConflict when the shelf changed since it was read
     */
    public function down(string $member, string $game): void
    {
        $other = $this->neighbour($member, $game, 1);

        if (null !== $other) {
            $this->shelves->moveWishAfter($member, $game, $other);
        }
    }

    /**
     * @param int<-1, 1> $step
     */
    private function neighbour(string $member, string $game, int $step): ?string
    {
        $shelf = $this->shelves->shelf($member);
        $moved = $shelf->wish($game) ?? throw ShelfRefused::because('The game is not wished.');
        $games = array_map(
            static fn (Wish $wish): string => $wish->game,
            array_values(array_filter($shelf->wishes(), static fn (Wish $wish): bool => $wish->level === $moved->level)),
        );

        return $games[array_flip($games)[$game] + $step] ?? null;
    }
}

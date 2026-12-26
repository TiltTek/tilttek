<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application\Contract;

use Tilttek\GameShelf\BringableGame;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Shelf;

/**
 * What the bundle keeps beside `ShelfStore`: whether a member shows their games at the game nights, which is a choice of
 * its own whatever the visibility of the shelf, and the removal of a shelf.
 */
interface ShelfRegistry
{
    /**
     * Whether the member shows the games they can bring at the game nights; no until they say so.
     */
    public function showsAtNights(string $member): bool;

    /**
     * Keeps the choice of a member who has a shelf; one without a shelf has nothing to show, and nothing is kept.
     */
    public function showAtNights(string $member, bool $shown): void;

    /**
     * The games that can be brought by those of the members who show them at the nights: once per member and game, member
     * after member in the order given.
     *
     * @param list<string> $members
     * @param int          $limit   1 or more, the most games given
     *
     * @return iterable<BringableGame>
     */
    public function bringable(array $members, int $limit): iterable;

    /**
     * Removes the shelf with its copies, its wishes, its notes and its choices. No event is raised.
     *
     * @throws ShelfConflict when the shelf changed since it was read, or is gone
     */
    public function delete(Shelf $shelf): void;
}

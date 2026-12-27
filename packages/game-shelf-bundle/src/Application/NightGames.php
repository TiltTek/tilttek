<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameShelf\BringableGame;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;

/**
 * The games members can bring to a game night, read from the shelves of those who chose to show them there. Unlike
 * `GameShelves::bringable()`, which follows the visibility of the shelf, a private shelf is read when its member agreed,
 * and a public one is not when they did not.
 */
final readonly class NightGames
{
    public function __construct(
        private ShelfRegistry $registry,
    ) {
    }

    /**
     * @param list<string> $members at most 2000
     * @param int          $limit   1 to 10 000, the most games given
     *
     * @return iterable<BringableGame>
     *
     * @throws InvalidShelf when there are too many members, or the limit is out of its bounds
     */
    public function of(array $members, int $limit): iterable
    {
        if (\count($members) > GameShelves::MAX_MEMBERS) {
            throw InvalidShelf::because(\sprintf('The games of at most %d members are read at once.', GameShelves::MAX_MEMBERS));
        }

        if ($limit < 1 || $limit > GameShelves::MAX_BRINGABLE) {
            throw InvalidShelf::because(\sprintf('At most 1 to %d games are given at once.', GameShelves::MAX_BRINGABLE));
        }

        return [] === $members ? [] : $this->registry->bringable(array_values(array_unique($members)), $limit);
    }
}

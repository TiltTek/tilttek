<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Night;

use Override;
use Tilttek\GameNight\Choice\OwnedGame;
use Tilttek\GameNight\Contract\ShelfReader;
use Tilttek\GameShelfBundle\Application\NightGames;

/**
 * Gives the game nights of `tilttek/game-night` the games of the members who chose to show them there. The bundle
 * registers it when the library is installed; `shelf_reader` of `tilttek/game-night-bundle` names it.
 */
final readonly class MemberShelves implements ShelfReader
{
    public function __construct(
        private NightGames $games,
    ) {
    }

    #[Override]
    public function games(array $members, int $limit): iterable
    {
        foreach ($this->games->of($members, $limit) as $game) {
            yield new OwnedGame($game->game, $game->owner);
        }
    }
}

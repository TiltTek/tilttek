<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameNight\Choice\OwnedGame;
use Tilttek\GameNight\Contract\ShelfReader;

/**
 * The games the members bring.
 */
final class Shelves implements ShelfReader
{
    /** @var array<string, list<string>> the games by member */
    public array $games = [];

    #[Override]
    public function games(array $members, int $limit): iterable
    {
        foreach ($members as $member) {
            foreach ($this->games[$member] ?? [] as $game) {
                yield new OwnedGame($game, $member);
            }
        }
    }
}

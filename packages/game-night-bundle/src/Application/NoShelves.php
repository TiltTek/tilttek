<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameNight\Contract\ShelfReader;

/**
 * No member shows a shelf: the suggestions come from the games of the club.
 */
final readonly class NoShelves implements ShelfReader
{
    #[Override]
    public function games(array $members, int $limit): iterable
    {
        return [];
    }
}

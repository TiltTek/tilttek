<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameNightBundle\Application\Contract\ClubLibrary;

/**
 * The club keeps no game: the members bring them all.
 */
final readonly class NoClubLibrary implements ClubLibrary
{
    #[Override]
    public function games(): iterable
    {
        return [];
    }
}

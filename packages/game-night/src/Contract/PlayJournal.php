<?php

declare(strict_types=1);

namespace Tilttek\GameNight\Contract;

use Tilttek\GameNight\PlayedGame;

/**
 * Receives the games played at a night, for the application's play log.
 */
interface PlayJournal
{
    /**
     * Keeps a play. One that comes with an identifier the journal has already is the same play sent again: it is not kept
     * twice, and nothing is raised.
     */
    public function record(PlayedGame $play): void;
}

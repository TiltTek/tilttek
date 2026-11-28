<?php

declare(strict_types=1);

namespace Tilttek\GameEngine\Contract;

use Tilttek\GameEngine\LogHeader;

/**
 * Whether the log of a finished table may be shown, seed included. A table whose seed other tables share — the same
 * game dealt to every player of a day, each at a table of their own — keeps its seed while those tables may still be
 * played: their draws would be told by it.
 */
interface SeedDisclosure
{
    /**
     * Whether the log of this table, whose game is over, may be shown now.
     */
    public function mayShow(LogHeader $header): bool;
}

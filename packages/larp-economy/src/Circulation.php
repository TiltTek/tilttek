<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

/**
 * The coins of the game: what the mint struck, what was withdrawn into the sink — taxes, fines —, and what remains in
 * the purses.
 */
final readonly class Circulation
{
    public int $inCirculation;

    public function __construct(
        public int $minted,
        public int $withdrawn,
    ) {
        $this->inCirculation = $minted - $withdrawn;
    }
}

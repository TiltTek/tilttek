<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

/**
 * The games the club or the store keeps, which nobody has to bring.
 */
interface ClubLibrary
{
    /**
     * The identifiers of the games in the catalogue; the suggestions read the first 500.
     *
     * @return iterable<string>
     */
    public function games(): iterable;
}

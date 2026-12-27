<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

/**
 * The places where the nights are held.
 */
interface VenueDirectory
{
    /**
     * The names of the venues, by identifier, those no longer in use included; one that is unknown is left out.
     *
     * @param list<string> $venues
     *
     * @return array<string, string>
     */
    public function names(array $venues): array;

    /**
     * The venues where a night may be planned, their names by identifier.
     *
     * @return array<string, string>
     */
    public function open(): array;
}

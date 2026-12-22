<?php

declare(strict_types=1);

namespace Tilttek\Conditions\Contract;

/**
 * Says what a character is immune to by nature or by what it wears — a construct to poison, the bearer of an amulet to
 * fear —, beside the immunities its conditions give.
 */
interface ImmunityProvider
{
    /**
     * @return list<string> the identifiers of the conditions; one the catalogue lacks changes nothing
     */
    public function immunities(string $character): array;
}

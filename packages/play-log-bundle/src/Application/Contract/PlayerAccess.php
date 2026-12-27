<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application\Contract;

/**
 * Who the viewer is, given by the application: every screen asks it before anything is read.
 */
interface PlayerAccess
{
    /**
     * The member who looks, by the identifier their seats are kept under, or null for a visitor: a stable identifier of
     * letters, digits, "_", ".", ":" and "-" that starts with a letter, 128 at most, never a name nor an address.
     */
    public function member(): ?string;

    /**
     * The groups the member plays in, their names by identifier: they read the plays of these groups, and log plays for
     * them.
     *
     * @return array<string, string>
     */
    public function groups(string $member): array;
}

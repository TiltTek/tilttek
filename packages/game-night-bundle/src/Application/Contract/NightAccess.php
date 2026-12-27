<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

/**
 * Who the viewer is and what they may do, given by the application: every screen asks it before anything is read.
 */
interface NightAccess
{
    /**
     * The member who looks, by the identifier their sign-ups are kept under, or null for a visitor: a stable identifier
     * of letters, digits, "_", ".", ":" and "-" that starts with a letter, 128 at most, never a name nor an address.
     */
    public function member(): ?string;

    /**
     * Whether the member may plan nights; they run those they host.
     */
    public function plans(string $member): bool;

    /**
     * Whether the member runs every night, whoever hosts it, and may plan one for another host.
     */
    public function manages(string $member): bool;
}

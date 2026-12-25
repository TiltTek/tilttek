<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

/**
 * Who the viewer is, given by the application: every screen asks it before anything is read.
 */
interface SessionAccess
{
    /**
     * The member who looks, by the identifier their series and their replies are kept under, or null for a visitor: a
     * stable identifier of letters, digits, "_", ".", ":" and "-" that starts with a letter, 128 at most, never a name nor
     * an address.
     */
    public function member(): ?string;
}

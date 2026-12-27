<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application\Contract;

/**
 * Who the viewer is and whose shelf they may open, given by the application: every screen asks it before anything is
 * read.
 */
interface ShelfAccess
{
    /**
     * The member who looks, by the identifier their shelf is kept under, or null for a visitor: a stable identifier of
     * letters, digits, "_", ".", ":" and "-" that starts with a letter, 128 at most, never a name nor an address.
     */
    public function member(): ?string;

    /**
     * Whether the viewer may open the page of another member's shelf, null being a visitor. What its member shows is
     * decided by its visibility; this is where the application refuses a blocked member, or a closed account.
     */
    public function opens(?string $viewer, string $owner): bool;
}

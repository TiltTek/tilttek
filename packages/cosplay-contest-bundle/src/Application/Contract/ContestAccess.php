<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application\Contract;

/**
 * Who the viewer is and what they run, given by the application: every page asks it.
 */
interface ContestAccess
{
    /**
     * The member who looks, by the identifier their entries are kept under, or null for a visitor: a stable identifier of
     * ASCII letters, digits, ".", "_" and "-", from a letter or a digit, 64 at most, never a name nor an address.
     */
    public function member(): ?string;

    /**
     * Whether the member runs this contest: its settings, its entries, its judges, its running order and its awards.
     */
    public function organizes(string $member, string $contest): bool;

    /**
     * Whether the member may open a new contest. `organizes()` is asked of that contest right after: answer it from the
     * same right, or listen to nothing else.
     */
    public function creates(string $member): bool;
}

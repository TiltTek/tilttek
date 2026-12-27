<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application\Contract;

/**
 * The members as the application names them.
 */
interface PlayerDirectory
{
    /**
     * The names of the members as the viewer may read them, by identifier. One without a name to show is left out: a
     * closed account, or one that blocked the viewer or that the viewer blocked.
     *
     * @param list<string> $members
     * @param string       $viewer  the member who reads the page or the file
     *
     * @return array<string, string>
     */
    public function names(array $members, string $viewer): array;

    /**
     * The members this one may seat in a play they log, their names by identifier: their friends, those of their groups.
     * The form lists them all: give a few hundred at most, and leave out who does not want to be found.
     *
     * @return array<string, string>
     */
    public function companions(string $member): array;
}

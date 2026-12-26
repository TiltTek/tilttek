<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application\Contract;

/**
 * The members as the application names them.
 */
interface ContestantDirectory
{
    /**
     * The names of the members, by identifier; one without a name to show is left out.
     *
     * @param list<string> $members
     *
     * @return array<array-key, string>
     */
    public function names(array $members): array;

    /**
     * The members this one may enter in a group with them, their names by identifier. The form lists them all: give a few
     * hundred at most, and only those who agreed to be found, since being named takes one of their entries.
     *
     * @return array<array-key, string>
     */
    public function companions(string $member): array;

    /**
     * The members an organiser may name as judges of a contest, their names by identifier.
     *
     * @return array<array-key, string>
     */
    public function judges(string $contest): array;
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

/**
 * The members as the application names them.
 */
interface MemberDirectory
{
    /**
     * The names of the members as the viewer may read them, by identifier. One without a name to show is left out: a
     * closed account, or one that blocked the viewer or that the viewer blocked.
     *
     * @param list<string> $members
     * @param string       $viewer  the member who reads the page
     *
     * @return array<string, string>
     */
    public function names(array $members, string $viewer): array;

    /**
     * The members who may host a night or lead a table, their names by identifier. The forms list them all: give a few
     * hundred at most.
     *
     * @return array<string, string>
     */
    public function hosts(): array;
}

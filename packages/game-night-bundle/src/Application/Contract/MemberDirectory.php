<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

/**
 * The members as the application names them.
 */
interface MemberDirectory
{
    /**
     * The names of the members, by identifier; one without a name to show, such as a closed account, is left out.
     *
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function names(array $members): array;

    /**
     * The members who may host a night or lead a table, their names by identifier. The forms list them all: give a few
     * hundred at most.
     *
     * @return array<string, string>
     */
    public function hosts(): array;
}

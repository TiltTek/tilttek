<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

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
}

<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application\Contract;

/**
 * The members as the application names them.
 */
interface MemberDirectory
{
    /**
     * The names of the members, by identifier; one without a name to show to the viewer, such as a closed account or
     * someone who blocked them, is left out.
     *
     * @param ?string      $viewer  the member who reads, or null for a visitor
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function names(?string $viewer, array $members): array;
}

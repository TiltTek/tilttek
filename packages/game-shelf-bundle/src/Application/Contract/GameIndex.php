<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application\Contract;

/**
 * The games of the catalogue by their titles, which the catalogue itself reads one at a time.
 */
interface GameIndex
{
    /**
     * The titles of the games, by identifier; a game the catalogue lost is left out.
     *
     * @param list<string> $games
     *
     * @return array<string, string>
     */
    public function titles(array $games): array;

    /**
     * The games the text finds, their titles by identifier, the best first, without those the catalogue hides.
     *
     * @param string $text  1 to 200 characters, as the member typed them but for the control characters
     * @param int    $limit 1 or more
     *
     * @return array<string, string>
     */
    public function search(string $text, int $limit): array;
}

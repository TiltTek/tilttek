<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameNightBundle\Application\Contract\GameIndex;

/**
 * An index of games that counts what it is asked.
 */
final class Titles implements GameIndex
{
    /** @var list<list<string>> */
    public array $asked = [];

    #[Override]
    public function titles(array $games): array
    {
        $this->asked[] = $games;

        return array_intersect_key(['azul' => 'Azul', 'chess' => 'Chess'], array_flip($games));
    }

    #[Override]
    public function search(string $text, int $limit): array
    {
        return [];
    }
}

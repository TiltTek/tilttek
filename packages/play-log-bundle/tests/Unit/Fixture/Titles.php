<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLogBundle\Application\Contract\GameIndex;

/**
 * An index of games that counts what it is asked.
 */
final class Titles implements GameIndex
{
    /** @var list<list<string>> */
    public array $asked = [];

    /**
     * @param array<string, string> $titles
     */
    public function __construct(
        private readonly array $titles = ['azul' => 'Azul', 'chess' => 'Chess'],
    ) {
    }

    #[Override]
    public function titles(array $games): array
    {
        $this->asked[] = $games;

        return array_intersect_key($this->titles, array_flip($games));
    }

    #[Override]
    public function search(string $text, int $limit): array
    {
        return [];
    }
}

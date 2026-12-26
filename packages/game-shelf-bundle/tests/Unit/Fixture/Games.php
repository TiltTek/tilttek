<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameShelfBundle\Application\Contract\GameIndex;

/**
 * An index of the application that remembers what it was asked.
 */
final class Games implements GameIndex
{
    /** @var array<string, string> */
    public array $titles = ['azul' => 'Azul', 'chess' => 'Chess <b>', 'go' => 'Go', 'old' => 'Old game'];

    /** @var list<string> */
    public array $searched = [];

    /** @var list<list<string>> */
    public array $asked = [];

    #[Override]
    public function titles(array $games): array
    {
        $this->asked[] = $games;

        return array_intersect_key($this->titles, array_flip($games));
    }

    #[Override]
    public function search(string $text, int $limit): array
    {
        $this->searched[] = $text;

        return array_filter($this->titles, static fn (string $title): bool => false !== mb_stripos($title, $text, encoding: 'UTF-8'));
    }
}

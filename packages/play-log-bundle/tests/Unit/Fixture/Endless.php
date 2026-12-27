<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;

/**
 * A log without an end, or of the pages given: each is full of the same play.
 */
final class Endless implements PlayCatalog
{
    public int $pages = \PHP_INT_MAX;

    /** @var list<int> */
    public array $offsets = [];

    public function __construct(
        private readonly Play $play,
    ) {
    }

    #[Override]
    public function page(PlayQuery $query, int $offset, int $limit): array
    {
        $this->offsets[] = $offset;

        return \count($this->offsets) > $this->pages ? [] : array_fill(0, $limit, $this->play);
    }

    #[Override]
    public function count(PlayQuery $query): int
    {
        return \PHP_INT_MAX;
    }
}

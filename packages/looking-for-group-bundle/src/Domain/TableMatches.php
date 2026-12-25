<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Override;

/**
 * The posts a search found, in order, and whether some may be missing.
 *
 * A search is partial when it read all it may and left some out, the weeks compared or the details missing: an older
 * post that fits may not be here, so that the page says so rather than "no table", and suggests a narrower search.
 *
 * @implements IteratorAggregate<int, TableMatch>
 */
final readonly class TableMatches implements Countable, IteratorAggregate
{
    /**
     * @param list<TableMatch> $matches
     */
    public function __construct(
        public array $matches,
        public bool $partial = false,
    ) {
    }

    public function isEmpty(): bool
    {
        return [] === $this->matches;
    }

    #[Override]
    public function count(): int
    {
        return \count($this->matches);
    }

    /**
     * @return ArrayIterator<int, TableMatch>
     */
    #[Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->matches);
    }
}

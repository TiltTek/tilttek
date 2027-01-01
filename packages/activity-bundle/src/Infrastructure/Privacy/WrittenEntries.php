<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Privacy;

use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;

/**
 * A journal whose reading waits for the missing positions, and that can also hand every entry visible now: an export
 * keeps no checkpoint that would jump over an entry committed late, and the erasure may follow it at once.
 */
interface WrittenEntries
{
    /**
     * The entries after the position that the filter matches, in the order of their positions, those above a missing
     * position included.
     *
     * @return list<Entry>
     */
    public function readWritten(int $after, int $limit, Filter $filter): array;
}

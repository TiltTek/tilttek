<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use Phil\Resource\ResourceReference;

/**
 * The members who show a badge on their profile, read from the profiles: a database answers with one query on the
 * badges shown, ordered by member so that a page follows the last member of the previous one.
 */
interface Earners
{
    /**
     * Up to `$limit` members who show the badge, by their reference, after the one given.
     *
     * @return list<ResourceReference>
     */
    public function showing(string $badge, int $limit, ?ResourceReference $after = null): array;
}

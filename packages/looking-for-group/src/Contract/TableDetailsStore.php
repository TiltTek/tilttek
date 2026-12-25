<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Contract;

use Phil\Listings\ListingId;
use Tilttek\LookingForGroup\TableDetails;

/**
 * Where the details of each post are kept, by the listing they describe. tilttek/looking-for-group-bundle keeps them
 * in Doctrine DBAL; the library ships one in memory for tests.
 */
interface TableDetailsStore
{
    public function save(ListingId $listing, TableDetails $details): void;

    public function get(ListingId $listing): ?TableDetails;

    /**
     * The details of several posts at once, so that a search reads them in one query rather than one per post.
     *
     * @param list<ListingId> $listings
     *
     * @return array<string, TableDetails> keyed by the value of each listing; a listing without details is left out
     */
    public function getMany(array $listings): array;

    /**
     * Deletes the details of the post; a post without details is no error.
     */
    public function delete(ListingId $listing): void;
}

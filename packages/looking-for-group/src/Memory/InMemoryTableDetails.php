<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Memory;

use Override;
use Phil\Listings\ListingId;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\TableDetails;

/**
 * The details of posts kept for the life of the object: for tests and demonstrations.
 */
final class InMemoryTableDetails implements TableDetailsStore
{
    /** @var array<string, TableDetails> */
    private array $details = [];

    #[Override]
    public function save(ListingId $listing, TableDetails $details): void
    {
        $this->details[$listing->value] = $details;
    }

    #[Override]
    public function get(ListingId $listing): ?TableDetails
    {
        return $this->details[$listing->value] ?? null;
    }

    #[Override]
    public function getMany(array $listings): array
    {
        $found = [];

        foreach ($listings as $listing) {
            if (isset($this->details[$listing->value])) {
                $found[$listing->value] = $this->details[$listing->value];
            }
        }

        return $found;
    }

    #[Override]
    public function delete(ListingId $listing): void
    {
        unset($this->details[$listing->value]);
    }

    public function reset(): void
    {
        $this->details = [];
    }
}

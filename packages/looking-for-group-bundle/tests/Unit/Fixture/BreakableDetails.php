<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Override;
use Phil\Listings\ListingId;
use RuntimeException;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\TableDetails;

/**
 * A store of details whose saves break down when it is asked to.
 */
final class BreakableDetails implements TableDetailsStore
{
    public bool $savesBreak = false;

    public function __construct(
        private readonly TableDetailsStore $details,
    ) {
    }

    #[Override]
    public function save(ListingId $listing, TableDetails $details): void
    {
        if ($this->savesBreak) {
            throw new RuntimeException('The store of details is down.');
        }

        $this->details->save($listing, $details);
    }

    #[Override]
    public function get(ListingId $listing): ?TableDetails
    {
        return $this->details->get($listing);
    }

    #[Override]
    public function getMany(array $listings): array
    {
        return $this->details->getMany($listings);
    }

    #[Override]
    public function delete(ListingId $listing): void
    {
        $this->details->delete($listing);
    }
}

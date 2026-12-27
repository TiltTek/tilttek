<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\Downtime\Contract\EntryStore;
use Tilttek\Downtime\Entry;

/**
 * A store on which someone else writes between the read and the write of the service, once.
 */
final class Interleaved implements EntryStore
{
    public ?Closure $meanwhile = null;

    public function __construct(private readonly EntryStore $store)
    {
    }

    #[Override]
    public function save(array $entries): array
    {
        [$meanwhile, $this->meanwhile] = [$this->meanwhile, null];

        if ($meanwhile instanceof Closure) {
            $meanwhile();
        }

        return $this->store->save($entries);
    }

    #[Override]
    public function entry(string $id): ?Entry
    {
        return $this->store->entry($id);
    }

    #[Override]
    public function entriesOf(string $campaign, string $character, int $limit): array
    {
        return $this->store->entriesOf($campaign, $character, $limit);
    }

    #[Override]
    public function openOf(string $campaign, string $character, int $limit): array
    {
        return $this->store->openOf($campaign, $character, $limit);
    }

    #[Override]
    public function queuedIn(string $campaign, int $limit): array
    {
        return $this->store->queuedIn($campaign, $limit);
    }

    #[Override]
    public function confirmedOutcomes(string $campaign, string $character, string $system, string $activity): array
    {
        return $this->store->confirmedOutcomes($campaign, $character, $system, $activity);
    }
}

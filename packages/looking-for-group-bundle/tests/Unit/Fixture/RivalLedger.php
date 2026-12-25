<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * A ledger where another request goes through just before the next application is added.
 */
final class RivalLedger implements RecordLedger
{
    /**
     * @param (Closure(): mixed)|null $rival
     */
    public function __construct(
        private readonly RecordLedger $ledger,
        public ?Closure $rival = null,
    ) {
    }

    #[Override]
    public function add(LedgerEntry $entry): bool
    {
        $rival = $this->rival;
        $this->rival = null;

        if ($rival instanceof Closure) {
            $rival();
        }

        return $this->ledger->add($entry);
    }

    #[Override]
    public function record(LedgerEntry $entry): void
    {
        $this->ledger->record($entry);
    }

    #[Override]
    public function remove(RecordKind $kind, string $id): void
    {
        $this->ledger->remove($kind, $id);
    }

    #[Override]
    public function writtenBy(MemberId $author, RecordKind $kind, int $limit, string $after = ''): array
    {
        return $this->ledger->writtenBy($author, $kind, $limit, $after);
    }

    #[Override]
    public function posts(int $limit, string $after = ''): array
    {
        return $this->ledger->posts($limit, $after);
    }

    #[Override]
    public function applicationsTo(ListingId $listing, int $limit, string $after = ''): array
    {
        return $this->ledger->applicationsTo($listing, $limit, $after);
    }

    #[Override]
    public function applicationsBefore(DateTimeImmutable $before, int $limit, string $after = ''): array
    {
        return $this->ledger->applicationsBefore($before, $limit, $after);
    }
}

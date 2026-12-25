<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Memory;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * Who wrote what, kept for the life of the object: for tests and demonstrations.
 */
final class InMemoryLedger implements RecordLedger
{
    /** @var array<string, LedgerEntry> */
    private array $entries = [];

    #[Override]
    public function add(LedgerEntry $entry): bool
    {
        if (isset($this->entries[$entry->kind->value.' '.$entry->id])) {
            return false;
        }

        $this->record($entry);

        return true;
    }

    #[Override]
    public function record(LedgerEntry $entry): void
    {
        $this->entries[$entry->kind->value.' '.$entry->id] = $entry;
    }

    #[Override]
    public function remove(RecordKind $kind, string $id): void
    {
        unset($this->entries[$kind->value.' '.$id]);
    }

    #[Override]
    public function writtenBy(MemberId $author, RecordKind $kind, int $limit, string $after = ''): array
    {
        return $this->page($kind, static fn (LedgerEntry $entry): bool => $entry->author->equals($author), $limit, $after);
    }

    #[Override]
    public function posts(int $limit, string $after = ''): array
    {
        return $this->page(RecordKind::Post, static fn (LedgerEntry $entry): bool => true, $limit, $after);
    }

    #[Override]
    public function applicationsTo(ListingId $listing, int $limit, string $after = ''): array
    {
        return $this->page(RecordKind::Application, static fn (LedgerEntry $entry): bool => $entry->listing->equals($listing), $limit, $after);
    }

    #[Override]
    public function applicationsBefore(DateTimeImmutable $before, int $limit, string $after = ''): array
    {
        return $this->page(RecordKind::Application, static fn (LedgerEntry $entry): bool => $entry->writtenAt < $before, $limit, $after);
    }

    public function reset(): void
    {
        $this->entries = [];
    }

    /**
     * @param Closure(LedgerEntry): bool $matches
     *
     * @return list<LedgerEntry>
     */
    private function page(RecordKind $kind, Closure $matches, int $limit, string $after): array
    {
        $found = array_filter($this->entries, static fn (LedgerEntry $entry): bool => $entry->kind === $kind && strcmp($entry->id, $after) > 0 && $matches($entry));
        usort($found, static fn (LedgerEntry $one, LedgerEntry $other): int => strcmp($one->id, $other->id));

        return \array_slice($found, 0, $limit);
    }
}

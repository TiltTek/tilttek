<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Event;

use Phil\Resource\ResourceReference;
use Tilttek\LuckTokens\Ledger\EntryType;
use Tilttek\LuckTokens\Ledger\LedgerEntry;

/**
 * The tokens of a holder moved to the one who replaces them, all the entries written together. Dispatched once they are
 * in the ledger, never for an operation sent again.
 */
final readonly class HolderReplaced
{
    /**
     * @param list<LedgerEntry> $entries for each kind, the entry out then the entry in
     */
    public function __construct(
        public ResourceReference $from,
        public ResourceReference $to,
        public array $entries,
    ) {
    }

    /**
     * How many tokens of each kind moved, zero included.
     *
     * @return array<string, int>
     */
    public function amounts(): array
    {
        $amounts = [];

        foreach ($this->entries as $entry) {
            if (EntryType::ReplacedIn === $entry->type && null !== $entry->kind) {
                $amounts[$entry->kind] = $entry->change;
            }
        }

        return $amounts;
    }
}

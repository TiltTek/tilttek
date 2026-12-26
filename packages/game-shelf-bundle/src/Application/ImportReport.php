<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

/**
 * What an import did, by numbers and identifiers: small enough to wait in a session for the page that shows it.
 */
final readonly class ImportReport
{
    /** The most games and rows named; the counts say how many there are in all. */
    public const int NAMED = 100;

    /**
     * @param int                   $rows            the rows of the file that were read
     * @param int                   $previouslyOwned the copies moved to previously owned by a synchronization
     * @param int                   $duplicates      the rows of a game an earlier row names already
     * @param SyncRefusal|null      $refusal         why the file was added instead of synchronized
     * @param list<string>          $refused         the games left out: their statuses do not go together, or the shelf is full
     * @param array<string, string> $unmatched       the games the catalogue does not hold, their pages by identifier
     * @param int                   $otherKinds      the games of a kind that is not imported
     * @param list<int>             $badRows         the rows that could not be read, the header being row 1
     */
    public function __construct(
        public int $rows,
        public int $copiesAdded,
        public int $copiesUpdated,
        public int $wishesAdded,
        public int $wishesUpdated,
        public int $playsUpdated,
        public int $unchanged,
        public int $previouslyOwned,
        public int $duplicates,
        public ?SyncRefusal $refusal,
        public array $refused,
        public int $refusedCount,
        public array $unmatched,
        public int $unmatchedCount,
        public int $otherKinds,
        public array $badRows,
        public int $badRowsCount,
    ) {
    }
}

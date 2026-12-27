<?php

declare(strict_types=1);

namespace Tilttek\GameCatalog\Import;

use Tilttek\GameCatalog\ExternalId;

/**
 * What an import found: the games of the catalogue, the identifiers the catalogue does not hold, the games of other
 * kinds than those imported, and the rows of the file left out.
 */
final readonly class CollectionImport
{
    /**
     * @param list<CollectionItem> $items      in the order of the file, one per entry
     * @param list<ExternalId>     $unmatched  no visible entry holds them, each once: a member may propose the game
     * @param list<ExternalId>     $otherKinds their entry is of a kind not imported, each once
     * @param int                  $duplicates rows merged into the item of an earlier row, of the same entry
     */
    public function __construct(
        public array $items,
        public array $unmatched,
        public array $otherKinds,
        public int $duplicates,
        public CollectionFile $file,
    ) {
    }
}

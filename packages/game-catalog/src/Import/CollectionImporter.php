<?php

declare(strict_types=1);

namespace Tilttek\GameCatalog\Import;

use Tilttek\GameCatalog\CollectionStatus;
use Tilttek\GameCatalog\Contract\CatalogStore;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\GameKind;

/**
 * Finds the games of a collection file in the catalogue, by their identifiers. It imports the role-playing games
 * unless told other kinds; a game the catalogue does not hold, or hides, is returned by its identifier, for the member
 * to propose it — nothing is added to the catalogue from the file.
 *
 * The rows of one game — a member may own two copies of it — make one item: every status they give, but previously owned
 * when a copy is still owned, the highest priority and the most plays.
 */
final readonly class CollectionImporter
{
    public function __construct(private CatalogStore $store)
    {
    }

    /**
     * @param list<GameKind> $kinds the kinds of games imported
     */
    public function import(CollectionFile $file, array $kinds = [GameKind::RolePlaying]): CollectionImport
    {
        $items = [];
        $unmatched = [];
        $otherKinds = [];
        $duplicates = 0;

        foreach ($file->rows as $row) {
            $id = $this->store->findByIdentifier($row->identifier);
            $entry = null === $id ? null : $this->store->entry($id);

            if (!$entry instanceof Entry || $entry->hidden) {
                $unmatched[$row->identifier->key()] = $row->identifier;
            } elseif (!\in_array($entry->details()->kind, $kinds, true)) {
                $otherKinds[$row->identifier->key()] = $row->identifier;
            } elseif (isset($items[$entry->id])) {
                ++$duplicates;
                $items[$entry->id] = $this->merged($items[$entry->id], $row);
            } else {
                $items[$entry->id] = new CollectionItem($entry->id, $row->statuses, $row->priority, $row->plays);
            }
        }

        return new CollectionImport(array_values($items), array_values($unmatched), array_values($otherKinds), $duplicates, $file);
    }

    private function merged(CollectionItem $item, CollectionRow $row): CollectionItem
    {
        $given = [...$item->statuses, ...$row->statuses];
        $owned = \in_array(CollectionStatus::Owned, $given, true);
        $priorities = array_filter([$item->priority, $row->priority], is_int(...));
        $plays = array_filter([$item->plays, $row->plays], is_int(...));

        return new CollectionItem(
            $item->entry,
            array_values(array_filter(
                CollectionStatus::cases(),
                static fn (CollectionStatus $status): bool => \in_array($status, $given, true) && (!$owned || CollectionStatus::PreviouslyOwned !== $status),
            )),
            [] === $priorities ? null : min($priorities),
            [] === $plays ? null : max($plays),
        );
    }
}

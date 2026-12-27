<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application;

use Override;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\PlayLogBundle\Application\Contract\GameIndex;

/**
 * The titles read from the catalogue one game at a time, and a search that finds a game by its exact identifier, since
 * the catalogue has no other.
 */
final readonly class CatalogGames implements GameIndex
{
    public function __construct(
        private Catalog $catalog,
    ) {
    }

    #[Override]
    public function titles(array $games): array
    {
        $titles = [];

        foreach ($games as $game) {
            $entry = $this->entry($game);

            if ($entry instanceof Entry) {
                $titles[$game] = $entry->details()->name;
            }
        }

        return $titles;
    }

    #[Override]
    public function search(string $text, int $limit): array
    {
        $entry = $this->entry($text);

        return $entry instanceof Entry && !$entry->hidden ? [$entry->id => $entry->details()->name] : [];
    }

    private function entry(string $game): ?Entry
    {
        try {
            return $this->catalog->get($game);
        } catch (EntryNotFound) {
            return null;
        }
    }
}

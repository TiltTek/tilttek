<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Override;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\GameNightBundle\Application\Contract\GameIndex;

/**
 * The titles read from the catalogue one game at a time, and a search that finds a game by its exact identifier, since
 * the catalogue has no other.
 */
final readonly class CatalogGames implements GameIndex
{
    public function __construct(
        private Catalog $catalog,
        private OpenGames $open,
    ) {
    }

    #[Override]
    public function titles(array $games): array
    {
        $titles = [];

        foreach ($games as $game) {
            try {
                $titles[$game] = $this->catalog->get($game)->details()->name;
            } catch (EntryNotFound) {
                // A game the catalogue lost is left out.
            }
        }

        return $titles;
    }

    #[Override]
    public function search(string $text, int $limit): array
    {
        $entry = $this->open->find($text);

        return $entry instanceof Entry ? [$entry->id => $entry->details()->name] : [];
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\Exception\EntryNotFound;

/**
 * The games a night may have: those the catalogue still has and does not hide.
 */
final readonly class OpenGames
{
    /** The shape of the identifiers the library takes for a game: nothing else reaches the catalogue. */
    private const string IDENTIFIER = '/^[A-Za-z][A-Za-z0-9_.:@-]{0,127}$/D';

    public function __construct(
        private Catalog $catalog,
    ) {
    }

    public function find(string $game): ?Entry
    {
        if (1 !== preg_match(self::IDENTIFIER, $game)) {
            return null;
        }

        try {
            $entry = $this->catalog->get($game);
        } catch (EntryNotFound) {
            return null;
        }

        return $entry->hidden ? null : $entry;
    }

    /**
     * @param list<string> $games
     *
     * @return list<string>
     */
    public function among(array $games): array
    {
        return array_values(array_filter($games, fn (string $game): bool => $this->find($game) instanceof Entry));
    }
}

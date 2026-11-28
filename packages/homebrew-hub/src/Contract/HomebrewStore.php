<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Contract;

use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\HomebrewSearch;

/**
 * Keeps the homebrews, each at a version, and finds them.
 */
interface HomebrewStore
{
    /**
     * The homebrew, or null when none has the identifier.
     */
    public function homebrew(string $id): ?Homebrew;

    /**
     * Keeps the homebrew at the next version, and returns it. A homebrew at version 0 is new; any other is kept only
     * when the store holds it at that version.
     *
     * @throws HomebrewConflict when the homebrew is new and the store has one of its identifier, or the store holds it
     *                          at another version; nothing is kept
     */
    public function save(Homebrew $homebrew): Homebrew;

    /**
     * The homebrews that answer the search, in its order, the page it asks: `HomebrewSearch::matches()` and
     * `HomebrewSearch::compare()` say what a store returns.
     *
     * @return list<Homebrew>
     */
    public function search(HomebrewSearch $search): array;
}

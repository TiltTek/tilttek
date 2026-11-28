<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Store;

use Override;
use Tilttek\HomebrewHub\Contract\HomebrewStore;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\HomebrewSearch;

/**
 * The homebrews in memory, for tests: they last as long as the object.
 */
final class InMemoryHomebrewStore implements HomebrewStore
{
    /** @var array<string, Homebrew> by identifier */
    private array $homebrews = [];

    #[Override]
    public function homebrew(string $id): ?Homebrew
    {
        return $this->homebrews[$id] ?? null;
    }

    #[Override]
    public function save(Homebrew $homebrew): Homebrew
    {
        if ($homebrew->version !== ($this->homebrews[$homebrew->id]->version ?? 0)) {
            throw HomebrewConflict::homebrew($homebrew->id);
        }

        return $this->homebrews[$homebrew->id] = $homebrew->withVersion($homebrew->version + 1);
    }

    #[Override]
    public function search(HomebrewSearch $search): array
    {
        $found = array_filter($this->homebrews, $search->matches(...));
        usort($found, $search->compare(...));

        return \array_slice($found, $search->offset, $search->limit);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Store;

use Override;
use Tilttek\MurderMystery\Contract\MysteryStoreInterface;
use Tilttek\MurderMystery\Exception\MysteryConflict;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;

/**
 * The scripts and parties in memory, for tests: they last as long as the object.
 */
final class InMemoryMysteryStore implements MysteryStoreInterface
{
    /** @var array<string, Mystery> */
    private array $mysteries = [];

    /** @var array<string, Party> */
    private array $parties = [];

    #[Override]
    public function mystery(string $id): ?Mystery
    {
        return $this->mysteries[$id] ?? null;
    }

    #[Override]
    public function saveMystery(Mystery $mystery): void
    {
        $this->mysteries[$mystery->id] = $mystery;
    }

    #[Override]
    public function party(string $id): ?Party
    {
        return $this->parties[$id] ?? null;
    }

    #[Override]
    public function saveParty(Party $party): void
    {
        if ($party->revision !== ($this->party($party->id)->revision ?? 0) + 1) {
            throw MysteryConflict::because(\sprintf('The party "%s" has changed since it was read: reload it and try again.', $party->id));
        }

        $this->parties[$party->id] = $party;
    }
}

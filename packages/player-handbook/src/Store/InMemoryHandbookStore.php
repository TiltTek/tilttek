<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Store;

use Override;
use Tilttek\PlayerHandbook\Contract\HandbookStoreInterface;
use Tilttek\PlayerHandbook\Edition;
use Tilttek\PlayerHandbook\Exception\HandbookConflict;

/**
 * The handbooks in memory, for tests: they last as long as the object.
 */
final class InMemoryHandbookStore implements HandbookStoreInterface
{
    /** @var array<string, array<int, Edition>> by campaign, then by number */
    private array $editions = [];

    /** @var array<string, array<string, int>> by campaign, then by player */
    private array $reads = [];

    #[Override]
    public function latest(string $campaign): ?Edition
    {
        $editions = $this->editions[$campaign] ?? [];

        return $editions[\count($editions)] ?? null;
    }

    #[Override]
    public function edition(string $campaign, int $number): ?Edition
    {
        return $this->editions[$campaign][$number] ?? null;
    }

    #[Override]
    public function saveEdition(Edition $edition): void
    {
        if ($edition->number !== \count($this->editions[$edition->campaign] ?? []) + 1) {
            throw HandbookConflict::because(\sprintf('The handbook of the campaign "%s" has a newer edition: reload it and try again.', $edition->campaign));
        }

        $this->editions[$edition->campaign][$edition->number] = $edition;
    }

    #[Override]
    public function lastRead(string $campaign, string $player): ?int
    {
        return $this->reads[$campaign][$player] ?? null;
    }

    #[Override]
    public function saveLastRead(string $campaign, string $player, int $edition): void
    {
        $this->reads[$campaign][$player] = $edition;
    }

    #[Override]
    public function forgetReader(string $campaign, string $player): void
    {
        unset($this->reads[$campaign][$player]);
    }
}

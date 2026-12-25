<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Store;

use Override;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Region;

/**
 * The campaigns in memory, for tests: they last as long as the object.
 */
final class InMemoryWestMarchesStore implements WestMarchesStoreInterface
{
    /** @var array<string, GameMaster> by campaign and member, in the order first kept */
    private array $gameMasters = [];

    /** @var array<string, Character> by identifier, in the order first kept */
    private array $characters = [];

    /** @var array<string, Outing> by identifier, in the order first kept */
    private array $outings = [];

    /** @var array<string, Region> by identifier, in the order first kept */
    private array $regions = [];

    /** @var array<string, OutingReport> by outing */
    private array $reports = [];

    #[Override]
    public function gameMasters(string $campaign): array
    {
        return array_values(array_filter($this->gameMasters, static fn (GameMaster $gameMaster): bool => $gameMaster->campaign === $campaign));
    }

    #[Override]
    public function saveGameMaster(GameMaster $gameMaster): void
    {
        $this->gameMasters[$gameMaster->campaign."\n".$gameMaster->member] = $gameMaster;
    }

    #[Override]
    public function character(string $id): ?Character
    {
        return $this->characters[$id] ?? null;
    }

    #[Override]
    public function characters(string $campaign): array
    {
        return array_values(array_filter($this->characters, static fn (Character $character): bool => $character->campaign === $campaign));
    }

    #[Override]
    public function saveCharacter(Character $character): void
    {
        $this->follows($character->id, $character->revision, $this->character($character->id)?->revision);
        $this->characters[$character->id] = $character;
    }

    #[Override]
    public function outing(string $id): ?Outing
    {
        return $this->outings[$id] ?? null;
    }

    #[Override]
    public function outings(string $campaign): array
    {
        return array_values(array_filter($this->outings, static fn (Outing $outing): bool => $outing->campaign === $campaign));
    }

    #[Override]
    public function openOutings(string $campaign): array
    {
        return array_values(array_filter($this->outings($campaign), static fn (Outing $outing): bool => $outing->status->isOpen()));
    }

    #[Override]
    public function saveOuting(Outing $outing): void
    {
        $this->follows($outing->id, $outing->revision, $this->outing($outing->id)?->revision);
        $this->outings[$outing->id] = $outing;
    }

    #[Override]
    public function saveSignup(Outing $outing, Character $character): void
    {
        $this->follows($outing->id, $outing->revision, $this->outing($outing->id)?->revision);
        $this->follows($character->id, $character->revision, $this->character($character->id)?->revision);
        $this->outings[$outing->id] = $outing;
        $this->characters[$character->id] = $character;
    }

    #[Override]
    public function region(string $id): ?Region
    {
        return $this->regions[$id] ?? null;
    }

    #[Override]
    public function regions(string $campaign): array
    {
        return array_values(array_filter($this->regions, static fn (Region $region): bool => $region->campaign === $campaign));
    }

    #[Override]
    public function saveRegion(Region $region): void
    {
        $this->follows($region->id, $region->revision, $this->region($region->id)?->revision);
        $this->regions[$region->id] = $region;
    }

    #[Override]
    public function report(string $outing): ?OutingReport
    {
        return $this->reports[$outing] ?? null;
    }

    #[Override]
    public function reports(string $campaign): array
    {
        return array_values(array_intersect_key($this->reports, array_column($this->outings($campaign), null, 'id')));
    }

    #[Override]
    public function saveReport(OutingReport $report, Outing $outing, array $characters): void
    {
        $this->follows($report->outing, $report->revision, $this->report($report->outing)?->revision);
        $this->follows($outing->id, $outing->revision, $this->outing($outing->id)?->revision);

        foreach ($characters as $character) {
            $this->follows($character->id, $character->revision, $this->character($character->id)?->revision);
        }

        $this->outings[$outing->id] = $outing;

        foreach ($characters as $character) {
            $this->characters[$character->id] = $character;
        }

        $this->reports[$report->outing] = $report;
    }

    #[Override]
    public function saveCorrectedReport(OutingReport $report): void
    {
        $kept = $this->report($report->outing) ?? throw MarchesConflict::because(\sprintf('The outing "%s" has no report yet.', $report->outing));
        $this->follows($report->outing, $report->revision, $kept->revision);
        $this->reports[$report->outing] = $report;
    }

    /** A record is saved over the revision it was read at, one more than the one kept, or 1 for a new one. */
    private function follows(string $id, int $revision, ?int $kept): void
    {
        if ($revision !== ($kept ?? 0) + 1) {
            throw MarchesConflict::because(\sprintf('"%s" has changed since it was read: reload it and try again.', $id));
        }
    }
}

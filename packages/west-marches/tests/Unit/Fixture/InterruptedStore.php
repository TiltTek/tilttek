<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Region;

/**
 * A store another writer reaches first: what is given to {@see before()} runs once, on the store itself, just before the
 * next call of that method.
 */
final class InterruptedStore implements WestMarchesStoreInterface
{
    /** @var array<string, Closure(WestMarchesStoreInterface): mixed> */
    private array $writers = [];

    public function __construct(private readonly WestMarchesStoreInterface $store)
    {
    }

    /**
     * @param Closure(WestMarchesStoreInterface): mixed $writer
     */
    public function before(string $method, Closure $writer): void
    {
        $this->writers[$method] = $writer;
    }

    #[Override]
    public function gameMasters(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->gameMasters($campaign);
    }

    #[Override]
    public function saveGameMaster(GameMaster $gameMaster): void
    {
        $this->reached(__FUNCTION__)->saveGameMaster($gameMaster);
    }

    #[Override]
    public function character(string $id): ?Character
    {
        return $this->reached(__FUNCTION__)->character($id);
    }

    #[Override]
    public function characters(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->characters($campaign);
    }

    #[Override]
    public function saveCharacter(Character $character): void
    {
        $this->reached(__FUNCTION__)->saveCharacter($character);
    }

    #[Override]
    public function outing(string $id): ?Outing
    {
        return $this->reached(__FUNCTION__)->outing($id);
    }

    #[Override]
    public function outings(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->outings($campaign);
    }

    #[Override]
    public function openOutings(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->openOutings($campaign);
    }

    #[Override]
    public function saveOuting(Outing $outing): void
    {
        $this->reached(__FUNCTION__)->saveOuting($outing);
    }

    #[Override]
    public function saveSignup(Outing $outing, Character $character): void
    {
        $this->reached(__FUNCTION__)->saveSignup($outing, $character);
    }

    #[Override]
    public function region(string $id): ?Region
    {
        return $this->reached(__FUNCTION__)->region($id);
    }

    #[Override]
    public function regions(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->regions($campaign);
    }

    #[Override]
    public function saveRegion(Region $region): void
    {
        $this->reached(__FUNCTION__)->saveRegion($region);
    }

    #[Override]
    public function report(string $outing): ?OutingReport
    {
        return $this->reached(__FUNCTION__)->report($outing);
    }

    #[Override]
    public function reports(string $campaign): array
    {
        return $this->reached(__FUNCTION__)->reports($campaign);
    }

    #[Override]
    public function saveReport(OutingReport $report, Outing $outing, array $characters): void
    {
        $this->reached(__FUNCTION__)->saveReport($report, $outing, $characters);
    }

    #[Override]
    public function saveCorrectedReport(OutingReport $report): void
    {
        $this->reached(__FUNCTION__)->saveCorrectedReport($report);
    }

    private function reached(string $method): WestMarchesStoreInterface
    {
        $writer = $this->writers[$method] ?? null;
        unset($this->writers[$method]);

        if ($writer instanceof Closure) {
            $writer($this->store);
        }

        return $this->store;
    }
}

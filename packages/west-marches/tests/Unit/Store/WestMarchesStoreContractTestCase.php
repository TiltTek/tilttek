<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit\Store;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Signup;

/**
 * What every store promises, whatever keeps its rows: extend it, and give an empty store.
 */
abstract class WestMarchesStoreContractTestCase extends TestCase
{
    private WestMarchesStoreInterface $store;

    private DateTimeImmutable $at;

    abstract protected function emptyStore(): WestMarchesStoreInterface;

    #[Override]
    protected function setUp(): void
    {
        $this->store = $this->emptyStore();
        $this->at = new DateTimeImmutable('2026-12-10 18:00 UTC');
    }

    public function testWhatIsNotKeptIsNull(): void
    {
        self::assertSame([null, null, null, null], [$this->store->character('x'), $this->store->outing('x'), $this->store->region('x'), $this->store->report('x')]);
        self::assertSame([[], [], [], [], [], []], [$this->store->gameMasters('c'), $this->store->characters('c'), $this->store->outings('c'), $this->store->openOutings('c'), $this->store->regions('c'), $this->store->reports('c')]);
    }

    public function testAGameMasterKeepsTheirPlace(): void
    {
        $this->store->saveGameMaster(new GameMaster('c', 'one'));
        $this->store->saveGameMaster(new GameMaster('c', 'two'));
        $this->store->saveGameMaster(new GameMaster('c', 'one', false));

        self::assertEquals([new GameMaster('c', 'one', false), new GameMaster('c', 'two')], $this->store->gameMasters('c'));
    }

    public function testOpenOutingsAreTheProposedAndTheScheduledOnesOfTheCampaign(): void
    {
        foreach (['played' => OutingStatus::Played, 'scheduled' => OutingStatus::Scheduled, 'cancelled' => OutingStatus::Cancelled, 'proposed' => OutingStatus::Proposed] as $id => $status) {
            $this->store->saveOuting($this->outing($id, 1, $status));
        }

        $this->store->saveOuting(new Outing('elsewhere', 'other', 'p', 'T', $this->at, revision: 1));

        self::assertSame(['scheduled', 'proposed'], array_map(static fn (Outing $outing): string => $outing->id, $this->store->openOutings('c')));
        self::assertSame(['played', 'scheduled', 'cancelled', 'proposed'], array_map(static fn (Outing $outing): string => $outing->id, $this->store->outings('c')));
    }

    public function testASignupKeepsItsOutingAndItsCharacterOrNeither(): void
    {
        $this->store->saveOuting($this->outing('o', 1));
        $this->store->saveCharacter($this->character(1));

        $joined = $this->outing('o', 1)->withSignup(new Signup('a', 'pa', $this->at));

        $this->refused('o', fn () => $this->store->saveSignup($this->outing('o', 1), $this->character(2)));
        $this->refused('a', fn () => $this->store->saveSignup($joined, $this->character(1)));
        $this->refused('a', fn () => $this->store->saveSignup($joined, $this->character(3)));
        self::assertEquals([$this->outing('o', 1), $this->character(1)], [$this->store->outing('o'), $this->store->character('a')]);

        $this->refused('gone', fn () => $this->store->saveSignup($this->outing('gone', 2), $this->character(2)));
        $this->refused('b', fn () => $this->store->saveSignup($joined, new Character('b', 'c', 'pb', 'B', revision: 2)));

        $this->store->saveSignup($joined, $this->character(2));
        self::assertEquals([$joined, $this->character(2)], [$this->store->outing('o'), $this->store->character('a')]);
    }

    public function testARegionIsSavedOverTheRevisionItWasReadAt(): void
    {
        $first = new Region('r', 'c', 'First', revision: 1);
        $this->store->saveRegion($first);

        foreach (['c', 'other'] as $campaign) {
            $this->refused('r', fn () => $this->store->saveRegion(new Region('r', $campaign, 'Second', revision: 1)));
        }

        $this->refused('r', fn () => $this->store->saveRegion(new Region('r', 'c', 'Second', revision: 3)));
        $this->refused('new', fn () => $this->store->saveRegion(new Region('new', 'c', 'New')));
        self::assertEquals([$first], $this->store->regions('c'));
        self::assertSame([], $this->store->regions('other'));

        $this->store->saveRegion($first->corrected('Corrected'));
        self::assertEquals(new Region('r', 'c', 'Corrected', revision: 2), $this->store->region('r'));
    }

    public function testAReportIsKeptWithItsOutingAndItsCharactersOrNotAtAll(): void
    {
        $this->store->saveOuting($this->outing('o', 1, OutingStatus::Scheduled));
        $this->store->saveCharacter($this->character(1));

        $played = $this->outing('o', 2, OutingStatus::Played);

        $this->refused('o', fn () => $this->store->saveReport($this->report('o', 0), $played, [$this->character(2)]));
        $this->refused('o', fn () => $this->store->saveReport($this->report('o', 1), $this->outing('o', 1, OutingStatus::Played), [$this->character(2)]));
        $this->refused('a', fn () => $this->store->saveReport($this->report('o', 1), $played, [$this->character(1)]));
        self::assertEquals([$this->outing('o', 1, OutingStatus::Scheduled), $this->character(1), null], [$this->store->outing('o'), $this->store->character('a'), $this->store->report('o')]);

        $this->store->saveReport($this->report('o', 1), $played, [$this->character(2)]);
        self::assertEquals([$played, $this->character(2), $this->report('o', 1)], [$this->store->outing('o'), $this->store->character('a'), $this->store->report('o')]);
        $this->refused('o', fn () => $this->store->saveReport($this->report('o', 1), $played->corrected(), []));
    }

    public function testTheReportsAreThoseOfTheCampaign(): void
    {
        $elsewhere = new Outing('x', 'other', 'p', 'T', $this->at, status: OutingStatus::Played, gameMaster: 'gm', scheduledAt: $this->at, revision: 1);
        $this->store->saveReport($this->report('x', 1), $elsewhere, []);
        $this->store->saveReport($this->report('o', 1), $this->outing('o', 1, OutingStatus::Played), []);

        self::assertEquals([$this->report('o', 1)], $this->store->reports('c'));
        self::assertEquals([$this->report('x', 1)], $this->store->reports('other'));
    }

    public function testACorrectedReportIsSavedOverTheRevisionItWasReadAt(): void
    {
        $report = $this->report('o', 1);
        $this->refused('o', fn () => $this->store->saveCorrectedReport($report));
        self::assertNull($this->store->report('o'));

        $this->store->saveReport($report, $this->outing('o', 1, OutingStatus::Played), []);

        $this->refused('o', fn () => $this->store->saveCorrectedReport($report));
        $this->refused('o', fn () => $this->store->saveCorrectedReport($report->corrected('Second')->corrected()));
        self::assertEquals($report, $this->store->report('o'));

        $this->store->saveCorrectedReport($report->corrected('Second'));
        self::assertEquals($report->corrected('Second'), $this->store->report('o'));
    }

    private function outing(string $id, int $revision, OutingStatus $status = OutingStatus::Proposed): Outing
    {
        $taken = OutingStatus::Proposed !== $status;

        return new Outing($id, 'c', 'p', 'T', $this->at, status: $status, gameMaster: $taken ? 'gm' : null, scheduledAt: $taken ? $this->at : null, revision: $revision);
    }

    private function character(int $revision): Character
    {
        return new Character('a', 'c', 'pa', 'A', revision: $revision);
    }

    private function report(string $outing, int $revision): OutingReport
    {
        return new OutingReport($outing, 'gm', $this->at, 'First', [new CharacterOutcome('a')], revision: $revision);
    }

    /**
     * @param Closure(): void $write
     */
    private function refused(string $id, Closure $write): void
    {
        try {
            $write();
        } catch (MarchesConflict $marchesConflict) {
            self::assertStringContainsString('"'.$id.'"', $marchesConflict->getMessage());

            return;
        }

        self::fail('Expected MarchesConflict for '.$id);
    }
}

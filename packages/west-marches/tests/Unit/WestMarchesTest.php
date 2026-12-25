<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\CharacterStatus;
use Tilttek\WestMarches\Exception\CharacterNotFound;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\Exception\NotAGameMaster;
use Tilttek\WestMarches\Exception\OutingNotFound;
use Tilttek\WestMarches\Exception\RegionNotFound;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\GameMasterLoad;
use Tilttek\WestMarches\GameMasterRewards;
use Tilttek\WestMarches\MapRegion;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Signup;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;
use Tilttek\WestMarches\Tests\Unit\Fixture\MarchesTestCase;
use Tilttek\WestMarches\WestMarches;

#[CoversClass(WestMarches::class)]
#[CoversClass(InMemoryWestMarchesStore::class)]
#[CoversClass(MarchesConflict::class)]
#[CoversClass(NotAGameMaster::class)]
final class WestMarchesTest extends MarchesTestCase
{
    public function testTheGroupOfGameMastersGrowsAndShrinks(): void
    {
        self::assertEquals([new GameMaster('c', 'gm1'), new GameMaster('c', 'gm2')], $this->marches->gameMasters('c'));
        self::assertSame([], $this->marches->gameMasters('other'));
        $this->conflict(fn (): mixed => $this->marches->addGameMaster('c', 'gm1'), '"gm1" is already a game master of the campaign.');

        self::assertEquals(new GameMaster('c', 'gm2', false), $this->marches->retireGameMaster('c', 'gm2'));
        self::assertEquals([new GameMaster('c', 'gm1'), new GameMaster('c', 'gm2', false)], $this->marches->gameMasters('c'));
        $this->denied(fn (): mixed => $this->marches->retireGameMaster('c', 'gm2'), '"gm2" is not an active game master of the campaign.');
        $this->denied(fn (): mixed => $this->marches->retireGameMaster('c', 'nobody'), '"nobody" is not an active game master of the campaign.');
        $this->conflict(fn (): mixed => $this->marches->retireGameMaster('c', 'gm1'), 'The group keeps at least one active game master.');

        self::assertEquals(new GameMaster('c', 'gm2'), $this->marches->addGameMaster('c', 'gm2'));
        self::assertTrue($this->marches->gameMasters('c')[1]->active);
    }

    public function testAGameMasterHandsOverTheirOutingsBeforeSteppingBack(): void
    {
        $this->marches->take('o1', 'gm2', $this->minutes(5));
        $this->conflict(fn (): mixed => $this->marches->retireGameMaster('c', 'gm2'), '"gm2" hands over the outings they hold before stepping back.');

        $this->marches->handOver('o1', 'gm1');
        self::assertFalse($this->marches->retireGameMaster('c', 'gm2')->active);
    }

    public function testAGroupHasFiftyGameMastersAtMost(): void
    {
        for ($i = 3; $i <= 50; ++$i) {
            $this->marches->addGameMaster('c', 'gm'.$i);
        }

        $this->invalid(fn (): mixed => $this->marches->addGameMaster('c', 'gm51'), 'A campaign has 50 game masters at most.');
        $this->marches->retireGameMaster('c', 'gm50');
        self::assertTrue($this->marches->addGameMaster('c', 'gm50')->active);
        self::assertCount(50, $this->marches->gameMasters('c'));
        self::assertTrue($this->marches->addGameMaster('other', 'gm51')->active);
    }

    public function testTheLoadOfEachGameMasterCountsWhatTheyHoldAndWhatTheyRan(): void
    {
        $this->propose('o2', 1);
        $this->propose('o3', 2);
        $this->propose('o4', 3);
        $this->marches->take('o1', 'gm1', $this->minutes(10));
        $this->marches->take('o2', 'gm1', $this->minutes(11));
        $this->marches->take('o3', 'gm2', $this->minutes(12));
        $this->marches->take('o4', 'gm2', $this->minutes(13));
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(10), 'Done.', [new CharacterOutcome('a')]));
        $this->marches->cancel('o4', 'gm2');
        $this->marches->addGameMaster('c', 'gm3');
        $this->marches->addGameMaster('other', 'gm1');

        $this->store->saveOuting(new Outing('x', 'other', 'p', 'T', $this->minutes(0), status: OutingStatus::Scheduled, gameMaster: 'gm1', scheduledAt: $this->minutes(1), revision: 1));

        self::assertEquals([
            new GameMasterLoad('gm1', true, 1, 1),
            new GameMasterLoad('gm2', true, 1, 0),
            new GameMasterLoad('gm3', true, 0, 0),
        ], $this->marches->load('c'));

        $this->marches->retireGameMaster('c', 'gm3');
        self::assertEquals(new GameMasterLoad('gm3', false, 0, 0), $this->marches->load('c')[2]);
    }

    public function testTheRewardsOfEachGameMasterComeFromTheirReports(): void
    {
        $this->marches->addGameMaster('c', 'gm3');
        $this->marches->addGameMaster('other', 'gm1');
        $this->marches->addCharacter(new Character('far', 'other', 'px', 'Far'));
        $this->marches->propose(new Outing('elsewhere', 'other', 'px', 'Elsewhere', $this->minutes(0)));
        $this->marches->signUp('elsewhere', 'far', $this->minutes(1));
        $this->marches->take('elsewhere', 'gm1', $this->minutes(2));
        $this->marches->report(new OutingReport('elsewhere', 'gm1', $this->minutes(2), 'S', [new CharacterOutcome('far', 900, 9)]));

        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o1', 'b', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(2));
        $this->marches->handOver('o1', 'gm2');
        $this->marches->report(new OutingReport('o1', 'gm2', $this->minutes(2), 'S', [new CharacterOutcome('a', 30, 1), new CharacterOutcome('b', 20)]));
        $this->marches->signUp($this->propose('o2', 1)->id, 'a', $this->minutes(3));
        $this->marches->take('o2', 'gm2', $this->minutes(4));
        $this->marches->report(new OutingReport('o2', 'gm2', $this->minutes(4), 'S', [new CharacterOutcome('a', -10, 2)]));
        $this->marches->retireGameMaster('c', 'gm2');

        self::assertEquals([
            new GameMasterRewards('gm1', true, 0, 0, 0, 0),
            new GameMasterRewards('gm2', false, 2, 3, 50, 3),
            new GameMasterRewards('gm3', true, 0, 0, 0, 0),
        ], $this->marches->rewards('c'));
        self::assertEquals(new GameMasterLoad('gm2', false, 0, 2), $this->marches->load('c')[1]);
    }

    public function testOutingsNobodyRanWeighOnNoGameMaster(): void
    {
        $this->propose('o2', 1);
        $this->marches->cancel('o2', 'gm1');
        $this->propose('o3', 1);
        $this->marches->take('o3', 'gm1', $this->minutes(2));
        $this->marches->cancel('o3', 'gm1');

        self::assertEquals([new GameMasterLoad('gm1', true, 0, 0), new GameMasterLoad('gm2', true, 0, 0)], $this->marches->load('c'));

        $this->marches->take($this->propose('o4', 1)->id, 'gm2', $this->minutes(2));
        $this->marches->take($this->propose('o5', 1)->id, 'gm2', $this->minutes(2));
        self::assertEquals(new GameMasterLoad('gm2', true, 2, 0), $this->marches->load('c')[1]);
    }

    public function testAnOutingWhosePartyIsEmptyIsCancelledNotReported(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(5));
        $this->marches->withdraw('o1', 'a');
        $this->conflict(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(5), 'S', [new CharacterOutcome('a')])), 'The report of the outing "o1" gives one outcome per character of its party, and no other.');
        self::assertSame(OutingStatus::Cancelled, $this->marches->cancel('o1', 'gm1')->status);
    }

    public function testOutingsPlayedAtOnceKeepTheOrderTheyWereProposed(): void
    {
        foreach (['o3' => 'b', 'o2' => 'a'] as $id => $character) {
            $this->propose($id, 1);
            $this->marches->signUp($id, $character, $this->minutes(1));
            $this->marches->take($id, 'gm1', $this->minutes(5));
        }

        foreach (['o2' => 'a', 'o3' => 'b'] as $id => $character) {
            $this->marches->report(new OutingReport($id, 'gm1', $this->minutes(5), 'S', [new CharacterOutcome($character)], ['north']));
        }

        self::assertSame(['o3', 'o2'], array_map(static fn (OutingReport $report): string => $report->outing, $this->marches->reports('c', Perspective::Players)));
        self::assertSame('o3', $this->marches->map('c', Perspective::Players)[0]->discoveredBy);
    }

    public function testAnExportFindsAMemberWhereTheRosterAndTheBoardForgetThem(): void
    {
        $this->marches->addCharacter(new Character('gmc', 'c', 'gm2', 'Played by gm2'));
        $this->marches->propose(new Outing('proposed', 'c', 'gm2', 'Proposed then cancelled', $this->minutes(1)));
        $this->marches->cancel('proposed', 'gm2');
        $this->marches->signUp($this->propose('joined', 1)->id, 'gmc', $this->minutes(1));
        $this->marches->cancel('joined', 'gm1');
        $this->marches->signUp('o1', 'gmc', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(5));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(5), 'S', [new CharacterOutcome('gmc')]));
        $this->marches->transferCharacter('gmc', 'pz', 'gm1');

        self::assertSame([], $this->marches->board('c'));
        self::assertNotContains('gm2', array_map(static fn (Character $character): string => $character->player, $this->marches->roster('c')));

        $named = array_filter($this->store->outings('c'), static fn (Outing $outing): bool => \in_array('gm2', [$outing->proposedBy, $outing->gameMaster, ...$outing->players(), ...$outing->waitingPlayers()], true));
        self::assertSame(['o1', 'proposed', 'joined'], array_map(static fn (Outing $outing): string => $outing->id, array_values($named)));
        self::assertContains('gm2', array_map(static fn (GameMaster $gameMaster): string => $gameMaster->member, $this->marches->gameMasters('c')));
    }

    public function testTheRosterTakesNewActiveCharacters(): void
    {
        $kept = $this->marches->addCharacter(new Character('e', 'c', 'pe', 'Eddard', 4, 30));
        self::assertSame(['e', 'c', 'pe', 'Eddard', 4, 30, CharacterStatus::Active, 1], [$kept->id, $kept->campaign, $kept->player, $kept->name, $kept->level, $kept->gold, $kept->status, $kept->revision]);
        self::assertSame($kept, $this->marches->character('e'));
        self::assertSame(['a', 'b', 'd', 'e'], array_map(static fn (Character $character): string => $character->id, $this->marches->roster('c')));
        self::assertSame([], $this->marches->roster('other'));

        $this->conflict(fn (): mixed => $this->marches->addCharacter(new Character('e', 'd', 'pe', 'Other')), 'A character "e" already exists.');
        $this->invalid(fn (): mixed => $this->marches->addCharacter(new Character('f', 'c', 'pf', 'F', revision: 1)), 'A character joins the roster active, never saved before.');
        $this->invalid(fn (): mixed => $this->marches->addCharacter(new Character('f', 'c', 'pf', 'F', status: CharacterStatus::Dead)), 'A character joins the roster active, never saved before.');
        self::assertNull($this->store->character('f'));

        $this->expectException(CharacterNotFound::class);
        $this->expectExceptionMessageIsOrContains('No character "ghost".');
        $this->marches->character('ghost');
    }

    public function testARosterHoldsTwoThousandCharacters(): void
    {
        for ($i = 4; $i <= 2_000; ++$i) {
            $this->store->saveCharacter(new Character('x'.$i, 'c', 'p', 'X', revision: 1));
        }

        $this->invalid(fn (): mixed => $this->marches->addCharacter(new Character('y', 'c', 'p', 'Y')), 'A roster holds 2000 characters at most.');
        self::assertSame(1, $this->marches->addCharacter(new Character('y', 'other', 'p', 'Y'))->revision);

        $store = new InMemoryWestMarchesStore();

        for ($i = 1; $i < 2_000; ++$i) {
            $store->saveCharacter(new Character('x'.$i, 'c', 'p', 'X', revision: 1));
        }

        self::assertSame(1, new WestMarches($store)->addCharacter(new Character('last', 'c', 'p', 'L'))->revision);
    }

    public function testACharacterRetiresOnlyWhenFree(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->conflict(fn (): mixed => $this->marches->retireCharacter('a'), 'The character "a" is signed up for the outing "o1".');

        $retired = $this->marches->retireCharacter('b');
        self::assertSame([CharacterStatus::Retired, 2], [$retired->status, $retired->revision]);
        self::assertSame($retired, $this->marches->character('b'));
        $this->conflict(fn (): mixed => $this->marches->retireCharacter('b'), 'The character "b" is retired.');
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'b', $this->minutes(1)), 'The character "b" is retired.');

        $this->marches->take('o1', 'gm1', $this->minutes(2));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(2), 'Back.', [new CharacterOutcome('a')]));
        self::assertSame(CharacterStatus::Retired, $this->marches->retireCharacter('a')->status);
    }

    public function testAGameMasterHandsACharacterToAnotherPlayerWithoutRewritingItsHistory(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->denied(fn (): mixed => $this->marches->transferCharacter('b', 'pz', 'pa'), '"pa" is not an active game master of the campaign.');
        $this->conflict(fn (): mixed => $this->marches->transferCharacter('a', 'pz', 'gm1'), 'The character "a" is signed up for the outing "o1".');
        $this->conflict(fn (): mixed => $this->marches->transferCharacter('b', 'pb', 'gm1'), 'The character "b" is already played by "pb".');

        $this->marches->take('o1', 'gm1', $this->minutes(2));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(2), 'Back.', [new CharacterOutcome('a', 5)]));

        $transferred = $this->marches->transferCharacter('a', 'pz', 'gm2');

        self::assertSame(['pz', 5, 4], [$transferred->player, $transferred->gold, $transferred->revision]);
        self::assertSame($transferred, $this->marches->character('a'));
        self::assertSame(['pa'], $this->marches->outingsOf('a')[0]->players());
    }

    public function testTheMapIsPreparedByTheGameMasters(): void
    {
        $region = $this->marches->addRegion(new Region('east', 'c', 'The east', 'Marshes.', 'A hydra.'));
        self::assertEquals(new Region('east', 'c', 'The east', 'Marshes.', 'A hydra.', 1), $region);
        $this->invalid(fn (): mixed => $this->marches->addRegion(new Region('west', 'c', 'W', revision: 1)), 'A region joins the map never saved before.');
        self::assertSame($region, $this->marches->region('east'));
        $this->conflict(fn (): mixed => $this->marches->addRegion(new Region('east', 'd', 'Other')), 'A region "east" already exists.');
        self::assertSame($region, $this->marches->region('east'));

        for ($i = 4; $i <= 2_000; ++$i) {
            $this->store->saveRegion(new Region('r'.$i, 'c', 'R', revision: 1));
        }

        $this->invalid(fn (): mixed => $this->marches->addRegion(new Region('west', 'c', 'W')), 'A map holds 2000 regions at most.');
        self::assertSame('other', $this->marches->addRegion(new Region('west', 'other', 'W'))->campaign);

        $this->expectException(RegionNotFound::class);
        $this->expectExceptionMessageIsOrContains('No region "ghost".');
        $this->marches->region('ghost');
    }

    public function testOutingsGoOnTheBoardProposed(): void
    {
        $kept = $this->marches->propose(new Outing('o2', 'c', 'pb', 'The tower', $this->minutes(1), 'Climb it.', 2, 5));
        self::assertSame(['o2', 'c', 'pb', 'The tower', 'Climb it.', 2, 5, OutingStatus::Proposed, 1], [$kept->id, $kept->campaign, $kept->proposedBy, $kept->title, $kept->goal, $kept->minPlayers, $kept->maxPlayers, $kept->status, $kept->revision]);
        self::assertEquals($this->minutes(1), $kept->proposedAt);
        self::assertSame($kept, $this->marches->outing('o2'));

        $this->conflict(fn (): mixed => $this->marches->propose(new Outing('o2', 'd', 'pb', 'Other', $this->minutes(1))), 'An outing "o2" already exists.');

        $refused = 'An outing goes on the board proposed, never saved before, without a game master, a party nor a waiting list.';
        $this->invalid(fn (): mixed => $this->marches->propose(new Outing('o3', 'c', 'pb', 'T', $this->minutes(1), revision: 1)), $refused);
        $this->invalid(fn (): mixed => $this->marches->propose(new Outing('o3', 'c', 'pb', 'T', $this->minutes(1), status: OutingStatus::Cancelled)), $refused);
        $this->invalid(fn (): mixed => $this->marches->propose(new Outing('o3', 'c', 'pb', 'T', $this->minutes(1), gameMaster: 'gm1', scheduledAt: $this->minutes(2))), $refused);
        $this->invalid(fn (): mixed => $this->marches->propose(new Outing('o3', 'c', 'pb', 'T', $this->minutes(1), party: [new Signup('a', 'pa', $this->minutes(1))])), $refused);
        $this->invalid(fn (): mixed => $this->marches->propose(new Outing('o3', 'c', 'pb', 'T', $this->minutes(1), waiting: [new Signup('a', 'pa', $this->minutes(1))])), $refused);
        self::assertNull($this->store->outing('o3'));

        $this->expectException(OutingNotFound::class);
        $this->expectExceptionMessageIsOrContains('No outing "ghost".');
        $this->marches->outing('ghost');
    }

    public function testABoardHoldsTwoHundredOpenOutings(): void
    {
        for ($i = 2; $i <= 198; ++$i) {
            $this->store->saveOuting(new Outing('x'.$i, 'c', 'p', 'T', $this->minutes(0), revision: 1));
        }

        $this->store->saveOuting(new Outing('gone', 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Cancelled, revision: 1));
        $this->store->saveOuting(new Outing('done', 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Played, gameMaster: 'gm1', scheduledAt: $this->minutes(1), revision: 1));
        $this->store->saveOuting(new Outing('held', 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Scheduled, gameMaster: 'gm1', scheduledAt: $this->minutes(1), revision: 1));
        self::assertSame(1, $this->propose('last', 1)->revision);

        $this->invalid(fn (): mixed => $this->propose('more', 1), 'A board holds 200 open outings at most.');
        self::assertSame(1, $this->marches->propose(new Outing('more', 'other', 'p', 'T', $this->minutes(0)))->revision);
    }

    public function testACampaignHoldsTenThousandOutings(): void
    {
        for ($i = 2; $i <= 10_000; ++$i) {
            $this->store->saveOuting(new Outing('x'.$i, 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Cancelled, revision: 1));
        }

        $this->invalid(fn (): mixed => $this->propose('more', 1), 'A campaign holds 10000 outings at most.');

        $store = new InMemoryWestMarchesStore();

        for ($i = 1; $i < 10_000; ++$i) {
            $store->saveOuting(new Outing('x'.$i, 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Cancelled, revision: 1));
        }

        self::assertSame(1, new WestMarches($store)->propose(new Outing('last', 'c', 'p', 'T', $this->minutes(0)))->revision);
    }

    public function testTheBoardShowsTheScheduledOutingsByDateThenTheProposedOnesOldestFirst(): void
    {
        $this->propose('late', 3);
        $this->propose('early', 2);
        $this->propose('first', 1);
        $this->propose('second', 1);
        $this->propose('gone', 1);
        $this->marches->take('late', 'gm1', $this->minutes(30));
        $this->marches->take('first', 'gm2', $this->minutes(20));
        $this->marches->cancel('gone', 'gm1');
        $this->marches->propose(new Outing('elsewhere', 'other', 'p', 'T', $this->minutes(0)));

        self::assertSame(['first', 'late', 'o1', 'second', 'early'], array_map(static fn (Outing $outing): string => $outing->id, $this->marches->board('c')));
    }

    public function testCharactersSignUpForOneOpenOutingAtATime(): void
    {
        $this->propose('o2', 1);
        $joined = $this->marches->signUp('o1', 'a', $this->minutes(1));

        self::assertEquals([new Signup('a', 'pa', $this->minutes(1))], $joined->party);
        self::assertSame([2, $joined], [$joined->revision, $this->marches->outing('o1')]);
        $this->conflict(fn (): mixed => $this->marches->signUp('o2', 'a', $this->minutes(1)), 'The character "a" is signed up for the outing "o1".');
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'a', $this->minutes(1)), 'The character "a" is signed up for the outing "o1".');

        $this->marches->addCharacter(new Character('a2', 'c', 'pa', 'Second of pa'));
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'a2', $this->minutes(1)), '"pa" already has a character in the party.');
        self::assertSame(['a2'], $this->marches->signUp('o2', 'a2', $this->minutes(1))->characters());

        $this->marches->addCharacter(new Character('foreign', 'other', 'px', 'X'));
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'foreign', $this->minutes(1)), 'The character "foreign" belongs to another campaign.');

        $this->expectException(CharacterNotFound::class);
        $this->marches->signUp('o1', 'ghost', $this->minutes(1));
    }

    public function testAPartyFillsUpToItsLimit(): void
    {
        $this->marches->propose(new Outing('small', 'c', 'pa', 'Small', $this->minutes(0), maxPlayers: 2));
        $this->marches->signUp('small', 'a', $this->minutes(1));
        self::assertTrue($this->marches->signUp('small', 'b', $this->minutes(1))->isFull());
        $this->conflict(fn (): mixed => $this->marches->signUp('small', 'd', $this->minutes(1)), 'The party of the outing "small" is full.');
    }

    public function testTheGameMasterOfAnOutingPlaysNoCharacterInIt(): void
    {
        $this->marches->addCharacter(new Character('gmc', 'c', 'gm1', 'Played by gm1'));
        $this->marches->signUp('o1', 'gmc', $this->minutes(1));
        $this->conflict(fn (): mixed => $this->marches->take('o1', 'gm1', $this->minutes(2)), '"gm1" plays in the party of the outing "o1" and cannot run it.');

        $this->marches->withdraw('o1', 'gmc');
        $this->marches->take('o1', 'gm1', $this->minutes(2));
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'gmc', $this->minutes(3)), '"gm1" runs the outing and plays no character in it.');

        $this->marches->signUp('o1', 'a', $this->minutes(3));
        $this->propose('o2', 1);
        $this->marches->addCharacter(new Character('gm2c', 'c', 'gm2', 'Played by gm2'));
        $this->marches->signUp('o2', 'gm2c', $this->minutes(3));
        $this->marches->take('o2', 'gm1', $this->minutes(4));
        $this->conflict(fn (): mixed => $this->marches->handOver('o2', 'gm2'), '"gm2" plays in the party of the outing "o2" and cannot run it.');
    }

    public function testCharactersWithdrawFromOpenOutings(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o1', 'b', $this->minutes(1));

        $left = $this->marches->withdraw('o1', 'a');

        self::assertSame([['b'], 4], [$left->characters(), $left->revision]);
        self::assertSame($left, $this->marches->outing('o1'));
        $this->conflict(fn (): mixed => $this->marches->withdraw('o1', 'a'), 'The character "a" is not in the party of the outing "o1".');
        self::assertSame(['o1'], array_map(static fn (Outing $outing): string => $outing->id, $this->marches->board('c')));

        $this->marches->cancel('o1', 'pa');
        $this->conflict(fn (): mixed => $this->marches->withdraw('o1', 'b'), 'The outing "o1" is cancelled.');
        $this->conflict(fn (): mixed => $this->marches->signUp('o1', 'a', $this->minutes(1)), 'The outing "o1" is cancelled.');
        self::assertCount(1, $this->marches->signUp($this->propose('o2', 1)->id, 'b', $this->minutes(1))->party);
    }

    public function testAGameMasterOfTheGroupTakesAProposedOuting(): void
    {
        $this->denied(fn (): mixed => $this->marches->take('o1', 'pa', $this->minutes(1)), '"pa" is not an active game master of the campaign.');
        $this->invalid(fn (): mixed => $this->marches->take('o1', 'gm1', $this->minutes(0)->modify('-1 second')), 'The outing "o1" is played at or after it was proposed.');

        $taken = $this->marches->take('o1', 'gm2', $this->minutes(0));
        self::assertSame([OutingStatus::Scheduled, 'gm2', 2], [$taken->status, $taken->gameMaster, $taken->revision]);
        self::assertEquals($this->minutes(0), $taken->scheduledAt);
        self::assertSame($taken, $this->marches->outing('o1'));
        $this->conflict(fn (): mixed => $this->marches->take('o1', 'gm1', $this->minutes(1)), 'The outing "o1" is scheduled: only a proposed outing is taken.');

        $this->expectException(OutingNotFound::class);
        $this->marches->take('ghost', 'gm1', $this->minutes(1));
    }

    public function testTheLoadSpreadsOverTheGroupWhenLimited(): void
    {
        $this->invalid(static fn (): mixed => new WestMarches(new InMemoryWestMarchesStore(), 0), 'The outings a game master holds at once is between 1 and '.\PHP_INT_MAX.'.');

        $limited = new WestMarches($this->store, 1);
        $this->propose('o2', 1);
        $this->propose('o3', 1);
        $limited->take('o1', 'gm1', $this->minutes(5));
        $this->conflict(fn (): mixed => $limited->take('o2', 'gm1', $this->minutes(5)), '"gm1" already holds 1 scheduled outings: another game master of the group takes this one.');
        self::assertSame('gm1', $limited->handOver('o1', 'gm1', $this->minutes(6))->gameMaster);

        $limited->take('o2', 'gm2', $this->minutes(5));
        $this->conflict(static fn (): mixed => $limited->handOver('o1', 'gm2'), '"gm2" already holds 1 scheduled outings: another game master of the group takes this one.');

        $this->marches->take('o3', 'gm2', $this->minutes(5));
        $this->conflict(static fn (): mixed => $limited->handOver('o2', 'gm2'), '"gm2" already holds 1 scheduled outings: another game master of the group takes this one.');
        $this->marches->cancel('o3', 'gm2');

        $two = new WestMarches($this->store, 2);
        self::assertSame('gm1', $two->take($this->propose('o4', 1)->id, 'gm1', $this->minutes(5))->gameMaster);
    }

    public function testAScheduledOutingChangesHandsOrDate(): void
    {
        $this->marches->take('o1', 'gm1', $this->minutes(5));

        $handed = $this->marches->handOver('o1', 'gm2');
        self::assertSame(['gm2', OutingStatus::Scheduled, 3], [$handed->gameMaster, $handed->status, $handed->revision]);
        self::assertEquals($this->minutes(5), $handed->scheduledAt);
        self::assertEquals($this->minutes(7), $this->marches->handOver('o1', 'gm1', $this->minutes(7))->scheduledAt);
        $this->denied(fn (): mixed => $this->marches->handOver('o1', 'nobody'), '"nobody" is not an active game master of the campaign.');

        $moved = $this->marches->reschedule('o1', $this->minutes(0));
        self::assertSame(['gm1', OutingStatus::Scheduled, 5], [$moved->gameMaster, $moved->status, $moved->revision]);
        self::assertEquals($this->minutes(0), $moved->scheduledAt);
        self::assertSame($moved, $this->marches->outing('o1'));
        $this->invalid(fn (): mixed => $this->marches->reschedule('o1', $this->minutes(0)->modify('-1 second')), 'The outing "o1" is played at or after it was proposed.');

        $this->propose('o2', 1);
        $this->conflict(fn (): mixed => $this->marches->reschedule('o2', $this->minutes(3)), 'The outing "o2" is proposed: only a scheduled outing is handed over, moved or reported.');
        $this->conflict(fn (): mixed => $this->marches->handOver('o2', 'gm1'), 'The outing "o2" is proposed: only a scheduled outing is handed over, moved or reported.');
    }

    public function testItsProposerOrAGameMasterCancelsAnOpenOuting(): void
    {
        $this->propose('o2', 1);
        $this->denied(fn (): mixed => $this->marches->cancel('o1', 'pb'), '"pb" is not an active game master of the campaign.');

        $cancelled = $this->marches->cancel('o1', 'pa');
        self::assertSame([OutingStatus::Cancelled, 2], [$cancelled->status, $cancelled->revision]);
        self::assertSame($cancelled, $this->marches->outing('o1'));
        $this->conflict(fn (): mixed => $this->marches->cancel('o1', 'gm1'), 'The outing "o1" is cancelled.');

        $this->marches->take('o2', 'gm1', $this->minutes(5));
        $this->denied(fn (): mixed => $this->marches->cancel('o2', 'pa'), '"pa" is not an active game master of the campaign.');
        self::assertSame(OutingStatus::Cancelled, $this->marches->cancel('o2', 'gm2')->status);

        $this->propose('o3', 1);
        self::assertSame(OutingStatus::Cancelled, $this->marches->cancel('o3', 'gm2')->status);
    }

    public function testTheReportPlaysTheOutingAndBringsThePartyBack(): void
    {
        $this->marches->signUp('o1', 'b', $this->minutes(1));
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(5));

        $report = new OutingReport('o1', 'gm1', $this->minutes(6), 'We found the barrow.', [new CharacterOutcome('b', died: true), new CharacterOutcome('a', 40, 1)], ['north'], 'The dragon noticed them.');

        $played = $this->marches->report($report);

        self::assertSame([OutingStatus::Played, 5], [$played->status, $played->revision]);
        self::assertSame($played, $this->marches->outing('o1'));
        self::assertSame([2, 40, CharacterStatus::Active, 3], [$this->marches->character('a')->level, $this->marches->character('a')->gold, $this->marches->character('a')->status, $this->marches->character('a')->revision]);
        self::assertSame(CharacterStatus::Dead, $this->marches->character('b')->status);
        self::assertEquals(new OutingReport('o1', 'gm1', $report->playedAt, 'We found the barrow.', $report->outcomes, ['north'], 'The dragon noticed them.', 1), $this->marches->reportOf('o1', Perspective::GameMaster));
        $forPlayers = $this->marches->reportOf('o1', Perspective::Players);
        self::assertInstanceOf(OutingReport::class, $forPlayers);
        self::assertSame(['', 'We found the barrow.'], [$forPlayers->notes, $forPlayers->summary]);
        $this->conflict(fn (): mixed => $this->marches->signUp($this->propose('o2', 7)->id, 'b', $this->minutes(7)), 'The character "b" is dead.');
        $this->conflict(fn (): mixed => $this->marches->report($report), 'The outing "o1" is played: only a scheduled outing is handed over, moved or reported.');
        $this->conflict(fn (): mixed => $this->marches->cancel('o1', 'gm1'), 'The outing "o1" is played.');
        $this->invalid(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', $report->outcomes, revision: 1)), 'A report is written once, never saved before.');
    }

    public function testOnlyTheGameMasterOfTheOutingReportsItWithOneOutcomePerCharacter(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o1', 'b', $this->minutes(1));
        $this->conflict(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', [new CharacterOutcome('a')])), 'The outing "o1" is proposed: only a scheduled outing is handed over, moved or reported.');
        $this->marches->take('o1', 'gm1', $this->minutes(5));

        $both = [new CharacterOutcome('a'), new CharacterOutcome('b')];
        $this->denied(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm2', $this->minutes(6), 'S', $both)), 'Only "gm1", who runs the outing "o1", writes its report.');
        $mismatch = 'The report of the outing "o1" gives one outcome per character of its party, and no other.';
        $this->conflict(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', [new CharacterOutcome('a')])), $mismatch);
        $this->conflict(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', [...$both, new CharacterOutcome('d')])), $mismatch);
        $this->conflict(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', [new CharacterOutcome('a'), new CharacterOutcome('d')])), $mismatch);
        $this->invalid(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(0)->modify('-1 second'), 'S', $both)), 'The outing "o1" is played at or after it was proposed.');
        $this->expectRegion(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', $both, ['ghost'])));

        $this->marches->addRegion(new Region('far', 'other', 'Far away'));
        $this->invalid(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', $both, ['north', 'far'])), 'The region "far" belongs to another campaign.');
        $this->invalid(fn (): mixed => $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(6), 'S', [new CharacterOutcome('a', 10), new CharacterOutcome('b', -1)])), 'The gold of a character is between 0 and 1000000000.');

        self::assertSame(OutingStatus::Scheduled, $this->marches->outing('o1')->status);
        self::assertSame([0, 2], [$this->marches->character('a')->gold, $this->marches->character('a')->revision]);
        self::assertNull($this->marches->reportOf('o1', Perspective::GameMaster));
        self::assertNull($this->marches->reportOf('o1', Perspective::Players));
        self::assertSame(OutingStatus::Played, $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(0), 'S', $both))->status);
    }

    public function testTheReportsAndTheOutingsOfACharacterFollowTheOrderTheyWerePlayed(): void
    {
        $this->propose('o2', 1);
        $this->propose('o3', 1);
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o2', 'b', $this->minutes(1));
        $this->marches->signUp('o3', 'd', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(9));
        $this->marches->take('o2', 'gm2', $this->minutes(4));
        $this->marches->take('o3', 'gm2', $this->minutes(6));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(9), 'First kept.', [new CharacterOutcome('a')], ['north', 'south'], 'Secret one.'));
        $this->marches->report(new OutingReport('o2', 'gm2', $this->minutes(4), 'Played first.', [new CharacterOutcome('b')], ['north'], 'Secret two.'));

        self::assertSame(['o2', 'o1'], array_map(static fn (OutingReport $report): string => $report->outing, $this->marches->reports('c', Perspective::GameMaster)));
        self::assertSame(['Secret two.', 'Secret one.'], array_map(static fn (OutingReport $report): string => $report->notes, $this->marches->reports('c', Perspective::GameMaster)));
        self::assertSame(['', ''], array_map(static fn (OutingReport $report): string => $report->notes, $this->marches->reports('c', Perspective::Players)));
        self::assertSame([], $this->marches->reports('other', Perspective::GameMaster));

        $this->marches->withdraw('o3', 'd');
        $this->marches->signUp('o3', 'a', $this->minutes(10));
        $this->marches->report(new OutingReport('o3', 'gm2', $this->minutes(2), 'Earliest.', [new CharacterOutcome('a')]));
        self::assertSame(['o3', 'o1'], array_map(static fn (Outing $outing): string => $outing->id, $this->marches->outingsOf('a')));
        self::assertSame(['o2'], array_map(static fn (Outing $outing): string => $outing->id, $this->marches->outingsOf('b')));
        self::assertSame([], $this->marches->outingsOf('d'));

        $this->expectException(OutingNotFound::class);
        $this->marches->reportOf('ghost', Perspective::GameMaster);
    }

    public function testTheOutingsOfAnUnknownCharacterAreNotRead(): void
    {
        $this->expectException(CharacterNotFound::class);
        $this->expectExceptionMessageIsOrContains('No character "ghost".');
        $this->marches->outingsOf('ghost');
    }

    public function testTheSharedMapUncoversWhatTheOutingsFound(): void
    {
        self::assertEquals([
            new MapRegion('north', 'The north', 'Pines.', 'A dragon sleeps.', null, null),
            new MapRegion('south', 'The south', 'Sand.', '', null, null),
        ], $this->marches->map('c', Perspective::GameMaster));
        self::assertSame([], $this->marches->map('c', Perspective::Players));

        $this->propose('o2', 1);
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o2', 'b', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(9));
        $this->marches->take('o2', 'gm2', $this->minutes(4));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(9), 'S', [new CharacterOutcome('a')], ['north']));
        $this->marches->report(new OutingReport('o2', 'gm2', $this->minutes(4), 'S', [new CharacterOutcome('b')], ['north']));

        self::assertEquals([
            new MapRegion('north', 'The north', 'Pines.', 'A dragon sleeps.', 'o2', $this->minutes(4)),
            new MapRegion('south', 'The south', 'Sand.', '', null, null),
        ], $this->marches->map('c', Perspective::GameMaster));
        self::assertEquals([new MapRegion('north', 'The north', 'Pines.', null, 'o2', $this->minutes(4))], $this->marches->map('c', Perspective::Players));
        self::assertSame([], $this->marches->map('other', Perspective::GameMaster));
    }

    public function testTheStoreSavesARecordOnlyOverTheRevisionItWasRead(): void
    {
        $stale = $this->marches->outing('o1');
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $changed = static fn (string $id): string => \sprintf('"%s" has changed since it was read: reload it and try again.', $id);
        $this->conflict(function () use ($stale): void {
            $this->store->saveOuting($stale->withSignup(new Signup('b', 'pb', $this->minutes(1))));
        }, $changed('o1'));
        $this->conflict(function (): void {
            $this->store->saveOuting(new Outing('new', 'c', 'p', 'T', $this->minutes(0)));
        }, $changed('new'));
        $this->conflict(function (): void {
            $this->store->saveOuting(new Outing('new', 'c', 'p', 'T', $this->minutes(0), revision: 2));
        }, $changed('new'));

        $character = $this->marches->character('a');
        $this->conflict(function () use ($character): void {
            $this->store->saveCharacter($character);
        }, $changed('a'));

        $this->marches->take('o1', 'gm1', $this->minutes(5));
        $outing = $this->marches->outing('o1');
        $report = new OutingReport('o1', 'gm1', $this->minutes(5), 'S', [new CharacterOutcome('a', 9)], revision: 1);
        $back = $character->after(new CharacterOutcome('a', 9));
        $this->conflict(function () use ($report, $outing, $back): void {
            $this->store->saveReport($report, $outing->played(), [$back->after(new CharacterOutcome('a'))]);
        }, $changed('a'));
        $this->conflict(function () use ($report, $outing, $back): void {
            $this->store->saveReport($report, $outing, [$back]);
        }, $changed('o1'));

        self::assertSame($outing, $this->store->outing('o1'));
        self::assertSame($character, $this->store->character('a'));
        self::assertNull($this->store->report('o1'));
    }

    public function testTheStoreKeepsEachCampaignApart(): void
    {
        $store = new InMemoryWestMarchesStore();
        $store->saveGameMaster(new GameMaster('ab', 'c'));
        $store->saveGameMaster(new GameMaster('a', 'bc'));
        $store->saveGameMaster(new GameMaster('a', 'bc', false));
        self::assertEquals([new GameMaster('a', 'bc', false)], $store->gameMasters('a'));
        self::assertEquals([new GameMaster('ab', 'c')], $store->gameMasters('ab'));

        $elsewhere = new Outing('x', 'other', 'p', 'T', $this->minutes(0), revision: 1);
        $here = new Outing('y', 'c', 'p', 'T', $this->minutes(0), revision: 1);
        $store->saveOuting($elsewhere);
        $store->saveOuting($here);
        self::assertSame([$here], $store->outings('c'));

        $store->saveRegion(new Region('far', 'other', 'Far', revision: 1));
        $store->saveRegion($near = new Region('near', 'c', 'Near', revision: 1));
        self::assertSame([$near], $store->regions('c'));

        $store->saveCharacter(new Character('elsewhere', 'other', 'p', 'E', revision: 1));
        $store->saveCharacter($hero = new Character('hero', 'c', 'p', 'H', revision: 1));
        self::assertSame([$hero], $store->characters('c'));
    }

    public function testTheStoreKeepsAReportWithRecordsItHasNotSeenYet(): void
    {
        $store = new InMemoryWestMarchesStore();
        $outing = new Outing('new', 'c', 'p', 'T', $this->minutes(0), status: OutingStatus::Played, gameMaster: 'gm', scheduledAt: $this->minutes(1), revision: 1);
        $character = new Character('fresh', 'c', 'p', 'F', revision: 1);
        $report = new OutingReport('new', 'gm', $this->minutes(1), 'S', [new CharacterOutcome('fresh')], revision: 1);
        $store->saveReport($report, $outing, [$character]);

        self::assertSame([$report, $outing, $character], [$store->report('new'), $store->outing('new'), $store->character('fresh')]);
    }
}

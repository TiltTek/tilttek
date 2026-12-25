<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\CharacterStatus;
use Tilttek\WestMarches\Exception\CharacterNotFound;
use Tilttek\WestMarches\Exception\OutingNotFound;
use Tilttek\WestMarches\GameMasterRewards;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Signup;
use Tilttek\WestMarches\Tests\Unit\Fixture\MarchesTestCase;
use Tilttek\WestMarches\WestMarches;

/**
 * The game masters correct the texts; the gold, the levels and the deaths already counted never move.
 */
#[CoversClass(WestMarches::class)]
#[CoversClass(Character::class)]
#[CoversClass(Outing::class)]
#[CoversClass(OutingReport::class)]
#[CoversClass(Region::class)]
final class CorrectionsTest extends MarchesTestCase
{
    public function testARegionIsCorrectedTextByText(): void
    {
        $renamed = $this->marches->correctRegion('north', 'gm1', 1, 'The far north');
        self::assertEquals(new Region('north', 'c', 'The far north', 'Pines.', 'A dragon sleeps.', 2), $renamed);
        self::assertSame($renamed, $this->marches->region('north'));

        self::assertEquals(new Region('north', 'c', 'The far north', 'Snow.', 'A dragon sleeps.', 3), $this->marches->correctRegion('north', 'gm2', 2, description: 'Snow.'));
        self::assertEquals(new Region('north', 'c', 'The far north', 'Snow.', '', 4), $this->marches->correctRegion('north', 'gm2', 3, secret: ''));
        self::assertSame(['north', 'south'], array_map(static fn (Region $region): string => $region->id, $this->store->regions('c')), 'A corrected region keeps its place.');

        $this->invalid(fn (): mixed => $this->marches->correctRegion('north', 'gm1', 4, ' '), 'The name of a region is UTF-8 text without control characters, 255 bytes at most, not blank.');
        $this->expectRegion(fn (): mixed => $this->marches->correctRegion('ghost', 'gm1', 1, 'G'));
    }

    public function testAnOutingIsCorrectedWhateverItsStatus(): void
    {
        $this->marches->propose(new Outing('o2', 'c', 'pb', 'The towr', $this->minutes(1), 'Climb.', 1, 2, 3, 9));
        $this->marches->signUp('o2', 'a', $this->minutes(2));
        $this->marches->signUp('o2', 'b', $this->minutes(2));
        $this->marches->joinWaitingList('o2', 'd', $this->minutes(3));
        $this->marches->take('o2', 'gm1', $this->minutes(5));

        $party = [new Signup('a', 'pa', $this->minutes(2)), new Signup('b', 'pb', $this->minutes(2))];
        $waiting = [new Signup('d', 'pd', $this->minutes(3))];
        $corrected = $this->marches->correctOuting('o2', 'gm2', 5, 'The tower');
        self::assertEquals(new Outing('o2', 'c', 'pb', 'The tower', $this->minutes(1), 'Climb.', 1, 2, 3, 9, OutingStatus::Scheduled, 'gm1', $this->minutes(5), $party, $waiting, 6), $corrected);
        self::assertSame($corrected, $this->marches->outing('o2'));

        $this->marches->report(new OutingReport('o2', 'gm1', $this->minutes(5), 'S', [new CharacterOutcome('a'), new CharacterOutcome('b')]));
        self::assertEquals(new Outing('o2', 'c', 'pb', 'The tower', $this->minutes(1), '', 1, 2, 3, 9, OutingStatus::Played, 'gm1', $this->minutes(5), $party, [], 8), $this->marches->correctOuting('o2', 'gm1', 7, goal: ''));

        $this->marches->cancel('o1', 'pa');
        self::assertSame(['Barrow', OutingStatus::Cancelled], [$this->marches->correctOuting('o1', 'gm1', 2, 'Barrow')->title, $this->marches->outing('o1')->status]);

        $this->invalid(fn (): mixed => $this->marches->correctOuting('o1', 'gm1', 3, ''), 'The title of an outing is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->expectException(OutingNotFound::class);
        $this->marches->correctOuting('ghost', 'gm1', 1, 'G');
    }

    public function testAReportIsCorrectedWithoutMovingWhatIsCounted(): void
    {
        $this->marches->signUp('o1', 'a', $this->minutes(1));
        $this->marches->signUp('o1', 'b', $this->minutes(1));
        $this->conflict(fn (): mixed => $this->marches->correctReport('o1', 'gm1', 1, 'S'), 'The outing "o1" has no report yet.');
        $this->marches->take('o1', 'gm1', $this->minutes(5));
        $outcomes = [new CharacterOutcome('a', 40, 2), new CharacterOutcome('b', died: true)];
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(5), 'Jon Smith came.', $outcomes, ['north'], 'The dragon woke.'));
        $roster = $this->marches->roster('c');
        $map = $this->marches->map('c', Perspective::Players);
        $rewards = $this->marches->rewards('c');

        $corrected = $this->marches->correctReport('o1', 'gm2', 1, 'A guest came.');
        self::assertEquals(new OutingReport('o1', 'gm1', $this->minutes(5), 'A guest came.', $outcomes, ['north'], 'The dragon woke.', 2), $corrected);
        self::assertSame($corrected, $this->marches->reportOf('o1', Perspective::GameMaster));
        self::assertEquals(new OutingReport('o1', 'gm1', $this->minutes(5), 'A guest came.', $outcomes, ['north'], '', 3), $this->marches->correctReport('o1', 'gm1', 2, notes: ''));
        self::assertSame(3, $this->marches->reportOf('o1', Perspective::Players)?->revision);

        self::assertSame($roster, $this->marches->roster('c'));
        self::assertEquals($map, $this->marches->map('c', Perspective::Players));
        self::assertEquals($rewards, $this->marches->rewards('c'));
        self::assertEquals(new GameMasterRewards('gm1', true, 1, 2, 40, 2), $rewards[0]);

        $this->invalid(fn (): mixed => $this->marches->correctReport('o1', 'gm1', 3, "\u{200B}"), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->expectException(OutingNotFound::class);
        $this->marches->correctReport('ghost', 'gm1', 1, 'G');
    }

    public function testACharacterIsRenamedWhateverItsStatus(): void
    {
        $this->marches->addCharacter(new Character('e', 'c', 'pe', 'Edard', 4, 30));
        $renamed = $this->marches->correctCharacter('e', 'gm1', 1, 'Eddard');
        self::assertEquals(new Character('e', 'c', 'pe', 'Eddard', 4, 30, CharacterStatus::Active, 2), $renamed);
        self::assertSame($renamed, $this->marches->character('e'));

        $this->marches->retireCharacter('e');
        self::assertEquals(new Character('e', 'c', 'pe', 'Ned', 4, 30, CharacterStatus::Retired, 4), $this->marches->correctCharacter('e', 'gm2', 3, 'Ned'));

        $this->invalid(fn (): mixed => $this->marches->correctCharacter('e', 'gm1', 4, ''), 'The name of a character is UTF-8 text without control characters, 255 bytes at most, not blank.');
        $this->expectException(CharacterNotFound::class);
        $this->marches->correctCharacter('ghost', 'gm1', 1, 'G');
    }

    /**
     * @param Closure(WestMarches, string, int): mixed $correct
     */
    #[DataProvider('corrections')]
    public function testOnlyAnActiveGameMasterCorrectsAndOnlyWhatTheyRead(string $id, Closure $correct): void
    {
        $this->propose('o2', 1);
        $this->marches->signUp('o1', 'd', $this->minutes(1));
        $this->marches->take('o1', 'gm1', $this->minutes(5));
        $this->marches->report(new OutingReport('o1', 'gm1', $this->minutes(5), 'S', [new CharacterOutcome('d')]));
        $this->marches->retireGameMaster('c', 'gm2');
        $this->marches->addGameMaster('other', 'stranger');

        foreach (['pa', 'gm2', 'stranger'] as $member) {
            $this->denied(fn (): mixed => $correct($this->marches, $member, 1), \sprintf('"%s" is not an active game master of the campaign.', $member));
        }

        foreach ([0, 2] as $revision) {
            $this->conflict(fn (): mixed => $correct($this->marches, 'gm1', $revision), \sprintf('"%s" has changed since it was read: reload it and try again.', $id));
        }

        $correct($this->marches, 'gm1', 1);
        $this->conflict(fn (): mixed => $correct($this->marches, 'gm1', 1), \sprintf('"%s" has changed since it was read: reload it and try again.', $id));
    }

    /**
     * @return iterable<string, array{string, Closure(WestMarches, string, int): mixed}>
     */
    public static function corrections(): iterable
    {
        yield 'a character' => ['a', static fn (WestMarches $marches, string $by, int $revision): Character => $marches->correctCharacter('a', $by, $revision, 'New')];
        yield 'a region' => ['north', static fn (WestMarches $marches, string $by, int $revision): Region => $marches->correctRegion('north', $by, $revision, 'New')];
        yield 'an outing' => ['o2', static fn (WestMarches $marches, string $by, int $revision): Outing => $marches->correctOuting('o2', $by, $revision, 'New')];
        yield 'a report' => ['o1', static fn (WestMarches $marches, string $by, int $revision): OutingReport => $marches->correctReport('o1', $by, $revision, 'New')];
    }
}

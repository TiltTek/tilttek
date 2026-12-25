<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\CharacterStatus;
use Tilttek\WestMarches\Exception\CharacterNotFound;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Exception\OutingNotFound;
use Tilttek\WestMarches\Exception\RegionNotFound;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\GameMasterLoad;
use Tilttek\WestMarches\GameMasterRewards;
use Tilttek\WestMarches\Internal\Guard;
use Tilttek\WestMarches\MapRegion;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Signup;

#[CoversClass(Guard::class)]
#[CoversClass(InvalidWestMarches::class)]
#[CoversClass(GameMaster::class)]
#[CoversClass(GameMasterLoad::class)]
#[CoversClass(GameMasterRewards::class)]
#[CoversClass(Character::class)]
#[CoversClass(CharacterOutcome::class)]
#[CoversClass(Signup::class)]
#[CoversClass(Outing::class)]
#[CoversClass(OutingStatus::class)]
#[CoversClass(OutingReport::class)]
#[CoversClass(Region::class)]
#[CoversClass(MapRegion::class)]
#[CoversClass(CharacterNotFound::class)]
#[CoversClass(OutingNotFound::class)]
#[CoversClass(RegionNotFound::class)]
final class ValuesTest extends TestCase
{
    private const string IDENTIFIER = 'is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.';

    public function testIdentifiersFollowTheShapeOfPlayerKnowledge(): void
    {
        $longest = 'a'.str_repeat('B9_.:-', 21).'x';
        self::assertSame(128, \strlen($longest));
        self::assertSame($longest, new GameMaster($longest, 'm')->campaign);

        foreach (['', '9a', '_a', 'a b', 'a@b', $longest.'x', "a\n", 'é'] as $refused) {
            $this->refused(static fn (): GameMaster => new GameMaster($refused, 'm'), 'The identifier of a campaign '.self::IDENTIFIER);
            $this->refused(static fn (): GameMaster => new GameMaster('c', $refused), 'The identifier of a member '.self::IDENTIFIER);
        }
    }

    public function testTextsAreBoundedUtf8WithoutControlCharacters(): void
    {
        self::assertSame(str_repeat('é', 127).'a', new Region('r', 'c', str_repeat('é', 127).'a')->name);
        $this->refused(static fn (): Region => new Region('r', 'c', str_repeat('é', 128)), 'The name of a region is UTF-8 text without control characters, 255 bytes at most, not blank.');

        foreach (['', '   ', "a\tb", "a\nb", "\xff", "a\u{7f}"] as $refused) {
            $this->refused(static fn (): Region => new Region('r', 'c', $refused), 'The name of a region is UTF-8 text without control characters, 255 bytes at most, not blank.');
        }

        $region = new Region('r', 'c', 'North', "Pines.\nSnow.", "A dragon.\n");
        self::assertSame("Pines.\nSnow.", $region->description);
        self::assertSame("A dragon.\n", $region->secret);
        self::assertSame('', new Region('r', 'c', 'N')->description);
        self::assertSame('', new Region('r', 'c', 'N')->secret);
        self::assertSame('  ', new Region('r', 'c', 'N', '  ')->description);
        self::assertSame(10_000, \strlen(new Region('r', 'c', 'N', str_repeat('a', 10_000), str_repeat('b', 10_000))->secret));
        $this->refused(static fn (): Region => new Region('r', 'c', 'N', str_repeat('a', 10_001)), 'The description of a region is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): Region => new Region('r', 'c', 'N', "a\rb"), 'The description of a region is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): Region => new Region('r', 'c', 'N', '', str_repeat('a', 10_001)), 'The secret of a region is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): Region => new Region('r9', 'c', 'N', '', "\x00"), 'The secret of a region is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): Region => new Region('9', 'c', 'N'), 'The identifier of a region '.self::IDENTIFIER);
        $this->refused(static fn (): Region => new Region('r', '9', 'N'), 'The identifier of a campaign '.self::IDENTIFIER);
        self::assertSame(['r', 'c'], [$region->id, $region->campaign]);
    }

    public function testABlankTextIsRefusedWhateverHidesIt(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $blank = ["\u{A0}\u{A0}", "\u{3000}", "\u{200B}", "\u{FEFF}", "\u{2060}", " \u{200B} \u{FEFF}", "\u{3164}", "\u{115F}", "\u{1160}", "\u{17B4}", "\u{17B5}", "\u{180B}", "\u{180F}", "\u{2800}", "\u{034F}", "\u{FE00}", "\u{FE0F}", "\u{FFA0}", "\u{E0100}", "\u{E01EF}", " \u{2800}\u{A0}"];

        foreach ($blank as $text) {
            $this->refused(static fn (): Character => new Character('ch', 'c', 'p', $text), 'The name of a character is UTF-8 text without control characters, 255 bytes at most, not blank.');
            $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', $text, $at), 'The title of an outing is UTF-8 text without control characters, 200 bytes at most, not blank.');
            $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, $text."\r\n", [new CharacterOutcome('a')]), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
            self::assertSame($text, new Outing('o', 'c', 'p', 'T', $at, $text)->goal);
            self::assertSame($text, new OutingReport('o', 'gm', $at, 'S', [new CharacterOutcome('a')], notes: $text)->notes);
        }

        foreach (["\n\n", "\r\n"] as $breaks) {
            $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, $breaks, [new CharacterOutcome('a')]), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        }

        foreach (["\u{1F469}\u{200D}\u{1F680}", "\u{2764}\u{FE0F}", "Bri\u{200B}enne", "\u{FEFF}Brienne"] as $visible) {
            self::assertSame($visible, new Character('ch', 'c', 'p', $visible)->name);
        }
    }

    public function testTheLineBreaksOfABrowserBecomeLineFeeds(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $outcomes = [new CharacterOutcome('a')];

        self::assertSame("a\nb\n\nc", new Outing('o', 'c', 'p', 'T', $at, "a\r\nb\n\r\nc")->goal);
        self::assertSame(["a\nb", "c\nd"], [new Region('r', 'c', 'N', "a\r\nb", "c\r\nd")->description, new Region('r', 'c', 'N', "a\r\nb", "c\r\nd")->secret]);
        $report = new OutingReport('o', 'gm', $at, "a\r\nb", $outcomes, notes: "c\r\nd");
        self::assertSame(["a\nb", "c\nd"], [$report->summary, $report->notes]);

        self::assertSame(2_000, \strlen(new Outing('o', 'c', 'p', 'T', $at, str_repeat("\r\n", 2_000))->goal), 'The bound counts what is kept.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, str_repeat("\r\n", 2_001)), 'The goal of an outing is UTF-8 text without control characters, 2000 bytes at most.');

        foreach (["a\rb", "a\r", "\r\r\n"] as $alone) {
            $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, $alone), 'The goal of an outing is UTF-8 text without control characters, 2000 bytes at most.');
        }

        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', "a\r\nb", $at), 'The title of an outing is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->refused(static fn (): Region => new Region('r', 'c', "a\r\nb"), 'The name of a region is UTF-8 text without control characters, 255 bytes at most, not blank.');
    }

    public function testARevisionIsNeverNegative(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');

        self::assertSame([0, \PHP_INT_MAX], [new Region('r', 'c', 'N')->revision, new Region('r', 'c', 'N', revision: \PHP_INT_MAX)->revision]);
        self::assertSame([0, \PHP_INT_MAX], [new OutingReport('o', 'gm', $at, 'S', [new CharacterOutcome('a')])->revision, new OutingReport('o', 'gm', $at, 'S', [new CharacterOutcome('a')], revision: \PHP_INT_MAX)->revision]);
        $this->refused(static fn (): Region => new Region('r', 'c', 'N', revision: -1), 'The revision of a region is between 0 and '.\PHP_INT_MAX.'.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', [new CharacterOutcome('a')], revision: -1), 'The revision of a report is between 0 and '.\PHP_INT_MAX.'.');
    }

    public function testASignupMovesOnlyTheRevision(): void
    {
        self::assertEquals(new Character('ch', 'c', 'p', 'Brienne', 3, 50, CharacterStatus::Active, 5), new Character('ch', 'c', 'p', 'Brienne', 3, 50, CharacterStatus::Active, 4)->signedUp());
        self::assertSame(CharacterStatus::Retired, new Character('ch', 'c', 'p', 'B', status: CharacterStatus::Retired)->signedUp()->status);
    }

    public function testLevelsAreAdvisedFromOneToThirty(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $range = new Outing('o', 'c', 'p', 'T', $at, minLevel: 3, maxLevel: 6);
        self::assertSame([false, true, true, false], array_map($range->suits(...), [2, 3, 6, 7]));
        self::assertSame([false, true, true], array_map(new Outing('o', 'c', 'p', 'T', $at, minLevel: 3)->suits(...), [2, 3, 30]));
        self::assertSame([true, true, false], array_map(new Outing('o', 'c', 'p', 'T', $at, maxLevel: 6)->suits(...), [1, 6, 7]));
        self::assertSame([false, true, true, false], array_map(new Outing('o', 'c', 'p', 'T', $at)->suits(...), [0, 1, 30, 31]));
        self::assertTrue(new Outing('o', 'c', 'p', 'T', $at, minLevel: 1, maxLevel: 1)->suits(1));
        self::assertTrue(new Outing('o', 'c', 'p', 'T', $at, minLevel: 30, maxLevel: 30)->suits(30));

        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minLevel: 0), 'The lowest level advised for an outing is between 1 and 30.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minLevel: 31), 'The lowest level advised for an outing is between 1 and 30.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, maxLevel: 0), 'The highest level advised for an outing is between 1 and 30.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, maxLevel: 31), 'The highest level advised for an outing is between 1 and 30.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minLevel: 5, maxLevel: 4), 'The highest level advised for an outing is between 5 and 30.');
    }

    public function testAWaitingListBelongsToAnOpenOuting(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        [$a, $b, $c] = [new Signup('a', 'pa', $at), new Signup('b', 'pb', $at), new Signup('c', 'pc', $at)];
        $fifty = array_map(static fn (int $i): Signup => new Signup('w'.$i, 'pw'.$i, $at), range(1, 50));
        self::assertCount(50, new Outing('o', 'c', 'p', 'T', $at, waiting: $fifty)->waiting);
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, waiting: [...$fifty, $a]), 'The waiting list of the outing "o" holds 50 characters at most.');

        $twice = 'A party and its waiting list hold each character once, and one character per player.';
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, party: [$a], waiting: [new Signup('a', 'pz', $at)]), $twice);
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, party: [$a], waiting: [new Signup('z', 'pa', $at)]), $twice);
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, waiting: [$a, new Signup('a', 'pz', $at)]), $twice);

        foreach ([OutingStatus::Played, OutingStatus::Cancelled] as $closed) {
            $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, status: $closed, gameMaster: 'gm', scheduledAt: $at, waiting: [$a]), 'Only an open outing has a waiting list.');
        }

        $outing = new Outing('o', 'c', 'p', 'T', $at, 'Goal', 2, 4, 3, 9, party: [$a], waiting: [$b], revision: 3);
        self::assertSame([['a'], ['pa'], ['b'], ['pb']], [$outing->characters(), $outing->players(), $outing->waitingCharacters(), $outing->waitingPlayers()]);
        $copy = static fn (array $party, array $waiting, int $revision = 4, OutingStatus $status = OutingStatus::Proposed): Outing => new Outing('o', 'c', 'p', 'T', $at, 'Goal', 2, 4, 3, 9, $status, OutingStatus::Proposed === $status ? null : 'gm', OutingStatus::Proposed === $status ? null : $at, $party, $waiting, $revision);

        self::assertEquals($copy([$a], [$b, $c]), $outing->withWaiting($c));
        self::assertEquals($copy([$a], [$c], 5), $outing->withWaiting($c)->withoutWaiting('b'));
        self::assertEquals($copy([$a, $c], [$b], 5), $outing->withWaiting($c)->withAdmitted($c));
        self::assertEquals($copy([$a, $c], [$b]), $outing->withSignup($c));
        self::assertEquals($copy([$a, $c, $b], [], 5), $outing->withSignup($c)->withAdmitted($b));
        self::assertEquals($copy([], [$b]), $outing->without('a'));
        self::assertEquals($copy([$a], [$b], 4, OutingStatus::Scheduled), $outing->scheduled('gm', $at));
        self::assertEquals($copy([$a], [], 5, OutingStatus::Played), $outing->scheduled('gm', $at)->played());
        self::assertEquals($copy([$a], [], 5, OutingStatus::Cancelled), $outing->scheduled('gm', $at)->cancelled());
    }

    public function testRewardsAreComparedByOutcome(): void
    {
        $rewards = new GameMasterRewards('gm', false, 2, 4, 50, 1);
        self::assertSame(['gm', false, 2, 4, 50, 1], [$rewards->member, $rewards->active, $rewards->outings, $rewards->characters, $rewards->gold, $rewards->levels]);
        self::assertSame([12.5, 0.25], [$rewards->goldPerCharacter(), $rewards->levelsPerCharacter()]);
        self::assertSame([0.0, 0.0], [new GameMasterRewards('gm', true, 0, 0, 0, 0)->goldPerCharacter(), new GameMasterRewards('gm', true, 0, 0, 0, 0)->levelsPerCharacter()]);
        self::assertSame([7.0, 2.0], [new GameMasterRewards('gm', true, 1, 1, 7, 2)->goldPerCharacter(), new GameMasterRewards('gm', true, 1, 1, 7, 2)->levelsPerCharacter()]);
    }

    public function testAGameMasterIsActiveUnlessSaidOtherwise(): void
    {
        self::assertTrue(new GameMaster('c', 'm')->active);
        self::assertFalse(new GameMaster('c', 'm', false)->active);
        self::assertSame('m', new GameMaster('c', 'm')->member);

        $load = new GameMasterLoad('m', true, 2, 5);
        self::assertSame(['m', true, 2, 5], [$load->member, $load->active, $load->scheduled, $load->played]);
    }

    public function testACharacterKeepsItsValuesWithinTheirRanges(): void
    {
        $character = new Character('ch', 'c', 'p', 'Brienne');
        self::assertSame(['ch', 'c', 'p', 'Brienne', 1, 0, CharacterStatus::Active, 0], [$character->id, $character->campaign, $character->player, $character->name, $character->level, $character->gold, $character->status, $character->revision]);
        self::assertTrue($character->isActive());
        self::assertFalse(new Character('ch', 'c', 'p', 'B', status: CharacterStatus::Dead)->isActive());
        self::assertFalse(new Character('ch', 'c', 'p', 'B', status: CharacterStatus::Retired)->isActive());

        $highest = new Character('ch', 'c', 'p', str_repeat('a', 255), 30, 1_000_000_000, revision: \PHP_INT_MAX);
        self::assertSame([30, 1_000_000_000, \PHP_INT_MAX], [$highest->level, $highest->gold, $highest->revision]);

        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', str_repeat('a', 256)), 'The name of a character is UTF-8 text without control characters, 255 bytes at most, not blank.');
        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', 'B', 0), 'The level of a character is between 1 and 30.');
        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', 'B', 31), 'The level of a character is between 1 and 30.');
        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', 'B', gold: -1), 'The gold of a character is between 0 and 1000000000.');
        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', 'B', gold: 1_000_000_001), 'The gold of a character is between 0 and 1000000000.');
        $this->refused(static fn (): Character => new Character('ch', 'c', 'p', 'B', revision: -1), 'The revision of a character is between 0 and '.\PHP_INT_MAX.'.');
        $this->refused(static fn (): Character => new Character('9', 'c', 'p', 'B'), 'The identifier of a character '.self::IDENTIFIER);
        $this->refused(static fn (): Character => new Character('ch', '9', 'p', 'B'), 'The identifier of a campaign '.self::IDENTIFIER);
        $this->refused(static fn (): Character => new Character('ch', 'c', '9', 'B'), 'The identifier of a player '.self::IDENTIFIER);
    }

    public function testACharacterChangesHandsRetiresAndComesBackFromOutings(): void
    {
        $character = new Character('ch', 'c', 'p', 'Brienne', 3, 50, revision: 4);

        $this->assertCharacter($character->withPlayer('q'), 'q', 3, 50, CharacterStatus::Active, 5);
        $this->assertCharacter($character->retired(), 'p', 3, 50, CharacterStatus::Retired, 5);
        $this->assertCharacter($character->after(new CharacterOutcome('ch', 25, 2)), 'p', 5, 75, CharacterStatus::Active, 5);
        $this->assertCharacter($character->after(new CharacterOutcome('ch', -50, died: true)), 'p', 3, 0, CharacterStatus::Dead, 5);
        $this->assertCharacter(new Character('ch', 'c', 'p', 'B', status: CharacterStatus::Retired)->after(new CharacterOutcome('ch')), 'p', 1, 0, CharacterStatus::Retired, 1);

        $this->refused(static fn (): Character => $character->after(new CharacterOutcome('ch', -51)), 'The gold of a character is between 0 and 1000000000.');
        $this->refused(static fn (): Character => $character->after(new CharacterOutcome('ch', levels: 28)), 'The level of a character is between 1 and 30.');
    }

    public function testAnOutcomeIsBounded(): void
    {
        $outcome = new CharacterOutcome('ch');
        self::assertSame(['ch', 0, 0, false], [$outcome->character, $outcome->gold, $outcome->levels, $outcome->died]);

        $extreme = new CharacterOutcome('ch', -1_000_000_000, 29, true);
        self::assertSame([-1_000_000_000, 29, true], [$extreme->gold, $extreme->levels, $extreme->died]);
        self::assertSame(1_000_000_000, new CharacterOutcome('ch', 1_000_000_000)->gold);

        $this->refused(static fn (): CharacterOutcome => new CharacterOutcome('ch', -1_000_000_001), 'The gold of an outcome is between -1000000000 and 1000000000.');
        $this->refused(static fn (): CharacterOutcome => new CharacterOutcome('ch', 1_000_000_001), 'The gold of an outcome is between -1000000000 and 1000000000.');
        $this->refused(static fn (): CharacterOutcome => new CharacterOutcome('ch', levels: -1), 'The levels of an outcome is between 0 and 29.');
        $this->refused(static fn (): CharacterOutcome => new CharacterOutcome('ch', levels: 30), 'The levels of an outcome is between 0 and 29.');
        $this->refused(static fn (): CharacterOutcome => new CharacterOutcome('9'), 'The identifier of a character '.self::IDENTIFIER);
    }

    public function testASignupKeepsWhoPlayedTheCharacter(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $signup = new Signup('ch', 'p', $at);
        self::assertSame(['ch', 'p', $at], [$signup->character, $signup->player, $signup->at]);

        $this->refused(static fn (): Signup => new Signup('9', 'p', $at), 'The identifier of a character '.self::IDENTIFIER);
        $this->refused(static fn (): Signup => new Signup('ch', '9', $at), 'The identifier of a player '.self::IDENTIFIER);
    }

    public function testAnOutingStartsProposedWithItsDefaults(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $outing = new Outing('o', 'c', 'p', 'The barrow', $at);

        self::assertSame(['o', 'c', 'p', 'The barrow', $at, '', 1, 6, OutingStatus::Proposed, null, null, [], 0], $this->values($outing));
        self::assertSame([], $outing->characters());
        self::assertSame([], $outing->players());
        self::assertFalse($outing->isFull());
        self::assertFalse($outing->isReady());
        self::assertSame($at, $outing->date());
        $later = new DateTimeImmutable('2026-12-12 UTC');
        self::assertSame($later, $outing->scheduled('gm', $later)->date());
    }

    public function testAnOutingHoldsTogether(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        self::assertSame(200, \strlen(new Outing('o', 'c', 'p', str_repeat('a', 200), $at)->title));
        self::assertSame("Go north.\nCome back.", new Outing('o', 'c', 'p', 'T', $at, goal: "Go north.\nCome back.")->goal);
        self::assertSame('   ', new Outing('o', 'c', 'p', 'T', $at, goal: '   ')->goal);
        self::assertSame(2_000, \strlen(new Outing('o', 'c', 'p', 'T', $at, goal: str_repeat('a', 2_000))->goal));
        self::assertSame([12, 12], [new Outing('o', 'c', 'p', 'T', $at, minPlayers: 12, maxPlayers: 12)->minPlayers, new Outing('o', 'c', 'p', 'T', $at, minPlayers: 12, maxPlayers: 12)->maxPlayers]);
        self::assertSame(3, new Outing('o', 'c', 'p', 'T', $at, minPlayers: 3, maxPlayers: 3)->maxPlayers);
        self::assertSame(\PHP_INT_MAX, new Outing('o', 'c', 'p', 'T', $at, revision: \PHP_INT_MAX)->revision);
        self::assertSame(OutingStatus::Cancelled, new Outing('o', 'c', 'p', 'T', $at, status: OutingStatus::Cancelled)->status);
        self::assertSame('gm', new Outing('o', 'c', 'p', 'T', $at, gameMaster: 'gm', scheduledAt: $at)->gameMaster);

        $this->refused(static fn (): Outing => new Outing('9', 'c', 'p', 'T', $at), 'The identifier of an outing '.self::IDENTIFIER);
        $this->refused(static fn (): Outing => new Outing('o', '9', 'p', 'T', $at), 'The identifier of a campaign '.self::IDENTIFIER);
        $this->refused(static fn (): Outing => new Outing('o', 'c', '9', 'T', $at), 'The identifier of a member '.self::IDENTIFIER);
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', str_repeat('a', 201), $at), 'The title of an outing is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', "T\nU", $at), 'The title of an outing is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, goal: str_repeat('a', 2_001)), 'The goal of an outing is UTF-8 text without control characters, 2000 bytes at most.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, goal: "a\tb"), 'The goal of an outing is UTF-8 text without control characters, 2000 bytes at most.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minPlayers: 0), 'The fewest players of an outing is between 1 and 12.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minPlayers: 13, maxPlayers: 13), 'The fewest players of an outing is between 1 and 12.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, minPlayers: 4, maxPlayers: 3), 'The most players of an outing is between 4 and 12.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, maxPlayers: 13), 'The most players of an outing is between 1 and 12.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, revision: -1), 'The revision of an outing is between 0 and '.\PHP_INT_MAX.'.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, gameMaster: '9', scheduledAt: $at), 'The identifier of a game master '.self::IDENTIFIER);
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, gameMaster: 'gm'), 'An outing has its game master and its date together, or neither.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, scheduledAt: $at), 'An outing has its game master and its date together, or neither.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, status: OutingStatus::Scheduled), 'A scheduled or played outing has its game master.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, status: OutingStatus::Played), 'A scheduled or played outing has its game master.');
    }

    public function testAPartyHoldsEachCharacterAndEachPlayerOnce(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');
        $a = new Signup('a', 'pa', $at);
        $b = new Signup('b', 'pb', $at);

        $outing = new Outing('o', 'c', 'p', 'T', $at, minPlayers: 2, maxPlayers: 2, party: [$a, $b]);
        self::assertSame(['a', 'b'], $outing->characters());
        self::assertSame(['pa', 'pb'], $outing->players());
        self::assertTrue($outing->isFull());
        self::assertTrue($outing->isReady());

        $one = new Outing('o', 'c', 'p', 'T', $at, minPlayers: 2, maxPlayers: 3, party: [$a]);
        self::assertFalse($one->isFull());
        self::assertFalse($one->isReady());
        self::assertTrue($one->withSignup($b)->isReady());
        self::assertSame([$a, $b, $c = new Signup('c', 'pc', $at)], new Outing('o', 'c', 'p', 'T', $at, party: [$a, $b])->withSignup($c)->party);
        self::assertFalse($one->withSignup($b)->isFull());

        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, maxPlayers: 1, party: [$a, $b]), 'The party of the outing "o" holds 1 players at most.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, party: [$a, new Signup('a', 'pc', $at)]), 'A party and its waiting list hold each character once, and one character per player.');
        $this->refused(static fn (): Outing => new Outing('o', 'c', 'p', 'T', $at, party: [$a, new Signup('c', 'pa', $at)]), 'A party and its waiting list hold each character once, and one character per player.');
    }

    public function testEveryChangeOfAnOutingKeepsTheRestAndCountsARevision(): void
    {
        $proposed = new DateTimeImmutable('2026-12-10 UTC');
        $at = new DateTimeImmutable('2026-12-12 UTC');
        $a = new Signup('a', 'pa', $proposed);
        $b = new Signup('b', 'pb', $proposed);
        $outing = new Outing('o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, party: [$a], revision: 3);

        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Scheduled, 'gm', $at, [$a], 4], $this->values($outing->scheduled('gm', $at)));
        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Proposed, null, null, [$a, $b], 4], $this->values($outing->withSignup($b)));
        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Proposed, null, null, [$b], 5], $this->values($outing->withSignup($b)->without('a')));
        self::assertSame([$a], $outing->withSignup($b)->without('b')->party);
        self::assertSame([$a], $outing->without('zz')->party);

        $scheduled = $outing->scheduled('gm', $at);
        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Played, 'gm', $at, [$a], 5], $this->values($scheduled->played()));
        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Cancelled, 'gm', $at, [$a], 5], $this->values($scheduled->cancelled()));
        self::assertSame(['o', 'c', 'p', 'T', $proposed, 'Goal', 2, 4, OutingStatus::Cancelled, null, null, [$a], 4], $this->values($outing->cancelled()));
    }

    public function testOnlyProposedAndScheduledOutingsAreOpen(): void
    {
        self::assertTrue(OutingStatus::Proposed->isOpen());
        self::assertTrue(OutingStatus::Scheduled->isOpen());
        self::assertFalse(OutingStatus::Played->isOpen());
        self::assertFalse(OutingStatus::Cancelled->isOpen());
    }

    public function testAReportGivesOneOutcomePerCharacter(): void
    {
        $at = new DateTimeImmutable('2026-12-12 UTC');
        $a = new CharacterOutcome('a', 10);
        $b = new CharacterOutcome('b', died: true);
        $report = new OutingReport('o', 'gm', $at, "We went.\nWe came back.", [$a, $b], ['r1', 'r2', 'r1', 'r3', 'r2'], "The wolf\nwas a druid.");

        self::assertSame(['o', 'gm', $at, "We went.\nWe came back.", [$a, $b], ['r1', 'r2', 'r3'], "The wolf\nwas a druid."], [$report->outing, $report->gameMaster, $report->playedAt, $report->summary, $report->outcomes, $report->discovered, $report->notes]);
        self::assertSame($b, $report->outcome('b'));
        self::assertNull($report->outcome('c'));

        $players = $report->forPlayers();
        self::assertSame(['o', 'gm', $at, "We went.\nWe came back.", [$a, $b], ['r1', 'r2', 'r3'], ''], [$players->outing, $players->gameMaster, $players->playedAt, $players->summary, $players->outcomes, $players->discovered, $players->notes]);

        $plain = new OutingReport('o', 'gm', $at, 'S', [$a]);
        self::assertSame([[], ''], [$plain->discovered, $plain->notes]);
        self::assertSame(['r1', 'r2'], new OutingReport('o', 'gm', $at, 'S', [$a], ['r1', 'r1', 'r2'])->discovered);
    }

    public function testAReportIsBounded(): void
    {
        $at = new DateTimeImmutable('2026-12-12 UTC');
        $a = [new CharacterOutcome('a')];
        $twelve = array_map(static fn (int $i): CharacterOutcome => new CharacterOutcome('c'.$i), range(1, 12));
        $regions = array_map(static fn (int $i): string => 'r'.$i, range(1, 64));

        self::assertCount(12, new OutingReport('o', 'gm', $at, 'S', $twelve)->outcomes);
        self::assertCount(64, new OutingReport('o', 'gm', $at, 'S', $a, $regions)->discovered);
        self::assertSame(20_000, \strlen(new OutingReport('o', 'gm', $at, str_repeat('a', 20_000), $a, [], str_repeat('b', 10_000))->summary));

        $this->refused(static fn (): OutingReport => new OutingReport('9', 'gm', $at, 'S', $a), 'The identifier of an outing '.self::IDENTIFIER);
        $this->refused(static fn (): OutingReport => new OutingReport('o', '9', $at, 'S', $a), 'The identifier of a game master '.self::IDENTIFIER);
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, ' ', $a), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, str_repeat('a', 20_001), $a), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, "a\tb", $a), 'The summary of a report is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', $a, [], str_repeat('a', 10_001)), 'The notes of a report is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', $a, [], "a\tb"), 'The notes of a report is UTF-8 text without control characters, 10000 bytes at most.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', []), 'A report gives 1 to 12 outcomes, one per character.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', [...$twelve, new CharacterOutcome('c13')]), 'A report gives 1 to 12 outcomes, one per character.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', [new CharacterOutcome('a'), new CharacterOutcome('a', 5)]), 'A report gives 1 to 12 outcomes, one per character.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', $a, [...$regions, 'r65']), 'A report names 64 regions at most.');
        $this->refused(static fn (): OutingReport => new OutingReport('o', 'gm', $at, 'S', $a, ['r1', '9']), 'The identifier of a region '.self::IDENTIFIER);
        self::assertSame(' ', new OutingReport('o', 'gm', $at, 'S', $a, [], ' ')->notes);
    }

    public function testAMapRegionIsDiscoveredOnceAnOutingFoundIt(): void
    {
        $at = new DateTimeImmutable('2026-12-12 UTC');
        $found = new MapRegion('r', 'North', 'Pines', 'Dragon', 'o', $at);
        self::assertSame(['r', 'North', 'Pines', 'Dragon', 'o', $at], [$found->id, $found->name, $found->description, $found->secret, $found->discoveredBy, $found->discoveredAt]);
        self::assertTrue($found->isDiscovered());
        self::assertFalse(new MapRegion('r', 'North', 'Pines', null, null, null)->isDiscovered());
    }

    public function testTheMissingRecordsAreNamed(): void
    {
        self::assertSame('No character "x".', CharacterNotFound::withId('x')->getMessage());
        self::assertSame('No outing "x".', OutingNotFound::withId('x')->getMessage());
        self::assertSame('No region "x".', RegionNotFound::withId('x')->getMessage());
        self::assertSame('Why.', InvalidWestMarches::because('Why.')->getMessage());
    }

    /**
     * @return list<mixed>
     */
    private function values(Outing $outing): array
    {
        return [$outing->id, $outing->campaign, $outing->proposedBy, $outing->title, $outing->proposedAt, $outing->goal, $outing->minPlayers, $outing->maxPlayers, $outing->status, $outing->gameMaster, $outing->scheduledAt, $outing->party, $outing->revision];
    }

    private function assertCharacter(Character $character, string $player, int $level, int $gold, CharacterStatus $status, int $revision): void
    {
        self::assertSame(['ch', 'c', $player, $level, $gold, $status, $revision], [$character->id, $character->campaign, $character->player, $character->level, $character->gold, $character->status, $character->revision]);
    }

    /**
     * @param Closure(): mixed $build
     */
    private function refused(Closure $build, string $message): void
    {
        try {
            $build();
        } catch (InvalidWestMarches $invalidWestMarches) {
            self::assertSame($message, $invalidWestMarches->getMessage());

            return;
        }

        self::fail('Expected InvalidWestMarches: '.$message);
    }
}

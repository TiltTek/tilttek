<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Tests\Unit;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Throwable;
use Tilttek\Dice\DiceRoller;
use Tilttek\Pbp\Absence;
use Tilttek\Pbp\Exception\GameNotFound;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Exception\NotAllowed;
use Tilttek\Pbp\Exception\PbpConflict;
use Tilttek\Pbp\Exception\PostNotFound;
use Tilttek\Pbp\Exception\SceneNotFound;
use Tilttek\Pbp\Exception\TurnChanged;
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Internal\DiceTags;
use Tilttek\Pbp\PaceStatus;
use Tilttek\Pbp\PlayByPost;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\Post;
use Tilttek\Pbp\PostKind;
use Tilttek\Pbp\Roll;
use Tilttek\Pbp\Scene;
use Tilttek\Pbp\SceneStatus;
use Tilttek\Pbp\Store\InMemoryPbpStore;
use Tilttek\Pbp\Turn;
use Tilttek\Pbp\TurnMode;

#[CoversClass(PlayByPost::class)]
#[CoversClass(InMemoryPbpStore::class)]
#[CoversClass(PbpConflict::class)]
#[CoversClass(NotAllowed::class)]
#[CoversClass(GameNotFound::class)]
#[CoversClass(SceneNotFound::class)]
#[CoversClass(PostNotFound::class)]
#[CoversClass(DiceTags::class)]
final class PlayByPostTest extends TestCase
{
    private InMemoryPbpStore $store;

    private PlayByPost $pbp;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryPbpStore();
        $this->pbp = new PlayByPost($this->store, randomizer: new Randomizer(new Mt19937(7)));
        $this->pbp->createGame(new Game('g', 'gm', 'Night falls'));

        foreach (['a', 'b', 'c'] as $index => $member) {
            $this->pbp->seat(new Player('g', $member, 'sheet-'.$member, 'Hero '.$member, $this->minutes($index)), 'gm');
        }

        $this->pbp->openScene(new Scene('free', 'g', 'The inn', $this->minutes(10), ['a', 'b']), 'gm');
        $this->pbp->openScene(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered), 'gm');
    }

    public function testAGameIsCreatedOnce(): void
    {
        self::assertEquals(new Game('g', 'gm', 'Night falls'), $this->pbp->game('g'));
        $this->conflict(fn (): mixed => $this->pbp->createGame(new Game('g', 'other', 'Again')), 'A game "g" already exists.');
        $this->fails(fn (): mixed => $this->pbp->game('none'), GameNotFound::class, 'No game "none".');
        self::assertSame('gm', $this->store->game('g')?->gameMaster);
    }

    public function testTheGameMasterSeatsThePlayers(): void
    {
        self::assertSame(['a', 'b', 'c'], array_map(static fn (Player $player): string => $player->member, $this->pbp->players('g')));
        self::assertSame([], $this->pbp->players('other'));
        $this->denied(fn (): mixed => $this->pbp->seat(new Player('g', 'd', 'sheet-d', 'Hero d', $this->minutes(0)), 'a'), 'Only the game master of "g" does this.');
        $this->conflict(fn (): mixed => $this->pbp->seat(new Player('g', 'gm', 'sheet-gm', 'Boss', $this->minutes(0)), 'gm'), 'The game master runs the game and plays no character in it.');
        $this->conflict(fn (): mixed => $this->pbp->seat(new Player('g', 'a', 'sheet-new', 'New', $this->minutes(0)), 'gm'), '"a" or the character "sheet-new" is already at the game.');
        $this->conflict(fn (): mixed => $this->pbp->seat(new Player('g', 'd', 'sheet-c', 'Copy', $this->minutes(0)), 'gm'), '"d" or the character "sheet-c" is already at the game.');
        $this->fails(fn (): mixed => $this->pbp->seat(new Player('none', 'd', 'sheet-d', 'Hero d', $this->minutes(0)), 'gm'), GameNotFound::class, 'No game "none".');

        foreach (range(4, 50) as $index) {
            $this->pbp->seat(new Player('g', 'p'.$index, 'sheet-'.$index, 'Hero', $this->minutes(0)), 'gm');
        }

        self::assertCount(50, $this->pbp->players('g'));
        $this->invalid(fn (): mixed => $this->pbp->seat(new Player('g', 'p51', 'sheet-51', 'Hero', $this->minutes(0)), 'gm'), 'A game seats 50 players at most.');
    }

    public function testAPlayerLeavesOnceOutOfEveryOpenScene(): void
    {
        $this->denied(function (): void { $this->pbp->unseat('g', 'c', 'a'); }, 'Only the game master of "g" does this.');
        $this->conflict(function (): void { $this->pbp->unseat('g', 'nobody', 'gm'); }, '"nobody" is not a player of the game "g".');
        $this->conflict(function (): void { $this->pbp->unseat('g', 'c', 'gm'); }, '"c" leaves the open scene "turns" first.');

        $this->pbp->archive('turns', 'gm');
        $this->pbp->unseat('g', 'c', 'gm');
        self::assertSame(['a', 'b'], array_map(static fn (Player $player): string => $player->member, $this->pbp->players('g')));
    }

    public function testAbsencesAreDeclaredByThoseAtTheGame(): void
    {
        $absence = new Absence('g', 'a', $this->minutes(100), $this->minutes(200), 'Holidays');

        self::assertSame($absence, $this->pbp->declareAbsence($absence, $this->minutes(0)));
        $this->pbp->declareAbsence(new Absence('g', 'gm', $this->minutes(0), $this->minutes(1)), $this->minutes(0));
        self::assertCount(2, $this->pbp->absences('g'));
        self::assertSame([], $this->pbp->absences('other'));
        $this->denied(fn (): mixed => $this->pbp->declareAbsence(new Absence('g', 'stranger', $this->minutes(0), $this->minutes(1)), $this->minutes(0)), '"stranger" is not at the game "g".');
        $this->fails(fn (): mixed => $this->pbp->declareAbsence(new Absence('none', 'a', $this->minutes(0), $this->minutes(1)), $this->minutes(0)), GameNotFound::class, 'No game "none".');

        self::assertFalse($this->pbp->isAbsent('g', 'a', $this->minutes(99)));
        self::assertTrue($this->pbp->isAbsent('g', 'a', $this->minutes(100)));
        self::assertFalse($this->pbp->isAbsent('g', 'b', $this->minutes(150)));
        self::assertFalse($this->pbp->isAbsent('g', 'a', $this->minutes(200)));
    }

    public function testDeclaringTheSameAbsenceAgainGivesTheOneKept(): void
    {
        $absence = new Absence('g', 'a', $this->minutes(100), $this->minutes(200), 'Holidays');
        $this->pbp->declareAbsence($absence, $this->minutes(0));

        self::assertSame($absence, $this->pbp->declareAbsence(new Absence('g', 'a', $this->minutes(100), $this->minutes(200), 'Holidays'), $this->minutes(50)));
        self::assertCount(1, $this->pbp->absences('g'));

        foreach ([
            new Absence('g', 'b', $this->minutes(100), $this->minutes(200), 'Holidays'),
            new Absence('g', 'a', $this->minutes(101), $this->minutes(200), 'Holidays'),
            new Absence('g', 'a', $this->minutes(100), $this->minutes(201), 'Holidays'),
            new Absence('g', 'a', $this->minutes(100), $this->minutes(200), 'Work'),
        ] as $count => $other) {
            self::assertSame($other, $this->pbp->declareAbsence($other, $this->minutes(0)));
            self::assertCount($count + 2, $this->pbp->absences('g'));
        }

        // An absence is declared while it is not over yet.
        $this->invalid(fn (): mixed => $this->pbp->declareAbsence($absence, $this->minutes(200)), 'An absence is declared before it is over.');
        self::assertSame($absence, $this->pbp->declareAbsence($absence, $this->minutes(199)));
    }

    public function testEachMemberKeepsTwentyAbsencesAhead(): void
    {
        foreach (range(1, 20) as $index) {
            $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(10 * $index), $this->minutes(10 * $index + 5)), $this->minutes(0));
        }

        $this->invalid(fn (): mixed => $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(500), $this->minutes(501)), $this->minutes(0)), 'A member keeps 20 absences ahead at most.');

        // The others still declare theirs, and an absence over no longer counts.
        $this->pbp->declareAbsence(new Absence('g', 'a', $this->minutes(500), $this->minutes(501)), $this->minutes(0));
        $this->pbp->declareAbsence(new Absence('g', 'gm', $this->minutes(500), $this->minutes(501)), $this->minutes(0));
        $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(500), $this->minutes(501)), $this->minutes(15));
        $this->invalid(fn (): mixed => $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(600), $this->minutes(601)), $this->minutes(15)), 'A member keeps 20 absences ahead at most.');
        self::assertCount(23, $this->pbp->absences('g'));
    }

    public function testTheGameMasterOpensNewScenesWithPlayersOfTheGame(): void
    {
        self::assertEquals(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, turnSince: $this->minutes(10), revision: 1), $this->pbp->scene('turns'));
        $this->fails(fn (): mixed => $this->pbp->scene('none'), SceneNotFound::class, 'No scene "none".');
        $this->denied(fn (): mixed => $this->pbp->openScene(new Scene('new', 'g', 'New', $this->minutes(0)), 'a'), 'Only the game master of "g" does this.');
        $this->conflict(fn (): mixed => $this->pbp->openScene(new Scene('free', 'g', 'Again', $this->minutes(0)), 'gm'), 'A scene "free" already exists.');
        $this->conflict(fn (): mixed => $this->pbp->openScene(new Scene('new', 'g', 'New', $this->minutes(0), ['a', 'gm']), 'gm'), '"gm" is not a player of the game "g".');
        self::assertNull($this->store->scene('new'));
    }

    #[DataProvider('scenesNotNew')]
    public function testAnOpenedSceneIsNew(Scene $scene): void
    {
        $this->invalid(fn (): mixed => $this->pbp->openScene($scene, 'gm'), 'A scene opens new, never saved before.');
    }

    /**
     * @return iterable<string, array{Scene}>
     */
    public static function scenesNotNew(): iterable
    {
        $at = new DateTimeImmutable('2026-12-10 12:00 UTC');

        yield 'saved' => [new Scene('new', 'g', 'New', $at, revision: 1)];
        yield 'with posts' => [new Scene('new', 'g', 'New', $at, posts: 1)];
        yield 'archived' => [new Scene('new', 'g', 'New', $at, status: SceneStatus::Archived)];
        yield 'with a turn taken' => [new Scene('new', 'g', 'New', $at, ['a', 'b'], turnIndex: 1)];
        yield 'with a turn begun' => [new Scene('new', 'g', 'New', $at, turnSince: $at)];
        yield 'with an activity' => [new Scene('new', 'g', 'New', $at, lastActivityAt: $at)];
    }

    public function testAGameHoldsAThousandScenes(): void
    {
        foreach (range(3, 1_000) as $index) {
            $this->store->saveScene(new Scene('s'.$index, 'g', 'Scene', $this->minutes(0), revision: 1));
        }

        $this->invalid(fn (): mixed => $this->pbp->openScene(new Scene('one-more', 'g', 'New', $this->minutes(0)), 'gm'), 'A game holds 1000 scenes at most.');
    }

    public function testEachOneReadsTheScenesTheyAreIn(): void
    {
        $ids = static fn (array $scenes): array => array_map(static fn (Scene $scene): string => $scene->id, $scenes);

        self::assertSame(['free', 'turns'], $ids($this->pbp->scenes('g', 'gm')));
        self::assertSame(['free', 'turns'], $ids($this->pbp->scenes('g', 'a')));
        self::assertSame(['turns'], $ids($this->pbp->scenes('g', 'c')));
        self::assertSame([], $ids($this->pbp->scenes('g', 'stranger')));
        $this->fails(fn (): mixed => $this->pbp->scenes('none', 'gm'), GameNotFound::class, 'No game "none".');
    }

    public function testTheGameMasterInvitesAndUninvites(): void
    {
        self::assertSame(['a', 'b', 'c'], $this->pbp->invite('free', 'c', 'gm')->participants);
        self::assertSame(2, $this->pbp->scene('free')->revision);
        $this->conflict(fn (): mixed => $this->pbp->invite('free', 'c', 'gm'), '"c" is already in the scene "free".');
        $this->conflict(fn (): mixed => $this->pbp->invite('free', 'gm', 'gm'), '"gm" is not a player of the game "g".');
        $this->denied(fn (): mixed => $this->pbp->invite('free', 'c', 'a'), 'Only the game master of "g" does this.');

        self::assertSame(['a', 'c'], $this->pbp->uninvite('free', 'b', 'gm')->participants);
        self::assertSame(['a', 'c'], $this->pbp->scene('free')->participants);
        $this->conflict(fn (): mixed => $this->pbp->uninvite('free', 'b', 'gm'), '"b" is not in the scene "free".');
        $this->denied(fn (): mixed => $this->pbp->uninvite('free', 'a', 'c'), 'Only the game master of "g" does this.');

        $this->pbp->archive('free', 'gm');
        $this->conflict(fn (): mixed => $this->pbp->invite('free', 'b', 'gm'), 'The scene "free" is archived.');
        $this->conflict(fn (): mixed => $this->pbp->uninvite('free', 'a', 'gm'), 'The scene "free" is archived.');
        $this->fails(fn (): mixed => $this->pbp->invite('none', 'a', 'gm'), SceneNotFound::class, 'No scene "none".');
    }

    public function testPlayersSpeakAsTheirCharactersAndTheGameMasterAsAnyone(): void
    {
        $said = $this->pbp->post('free', 'a', PostKind::InCharacter, 'Hello.', $this->minutes(20));
        $gm = $this->pbp->post('free', 'gm', PostKind::InCharacter, 'Welcome.', $this->minutes(20), npc: 'The innkeeper');
        $emote = $this->pbp->post('free', 'b', PostKind::Emote, 'waves', $this->minutes(21), silent: true);
        $aside = $this->pbp->post('free', 'b', PostKind::OutOfCharacter, 'Brb.', $this->minutes(22));

        self::assertEquals(new Post('free', 1, 'a', PostKind::InCharacter, 'Hello.', $this->minutes(20), 'sheet-a', 'Hero a'), $said);
        self::assertEquals(new Post('free', 2, 'gm', PostKind::InCharacter, 'Welcome.', $this->minutes(20), null, 'The innkeeper'), $gm);
        self::assertEquals(new Post('free', 3, 'b', PostKind::Emote, 'waves', $this->minutes(21), 'sheet-b', 'Hero b', silent: true), $emote);
        self::assertEquals(new Post('free', 4, 'b', PostKind::OutOfCharacter, 'Brb.', $this->minutes(22)), $aside);
        self::assertEquals([$said, $gm, $emote, $aside], $this->store->posts('free'));
        self::assertEquals(new Scene('free', 'g', 'The inn', $this->minutes(10), ['a', 'b'], turnSince: $this->minutes(10), lastActivityAt: $this->minutes(22), posts: 4, revision: 5), $this->pbp->scene('free'));

        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::InCharacter, 'I am him.', $this->minutes(30), npc: 'Someone'), 'Only the game master speaks for a non-player character.');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'gm', PostKind::InCharacter, 'Who speaks?', $this->minutes(30)), 'A post in character or an emote names who speaks; a post out of character or a whisper names no character.');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'gm', PostKind::OutOfCharacter, 'Aside', $this->minutes(30), npc: 'Someone'), 'A post in character or an emote names who speaks; a post out of character or a whisper names no character.');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Aside', $this->minutes(30), npc: 'Someone'), 'A post in character or an emote names who speaks; a post out of character or a whisper names no character.');
        $this->denied(fn (): mixed => $this->pbp->post('free', 'c', PostKind::OutOfCharacter, 'Hi', $this->minutes(30)), '"c" is not in the scene "free".');
        $this->conflict(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Late', $this->minutes(21)), 'A post in the scene "free" is dated at or after its last activity.');
        $this->fails(fn (): mixed => $this->pbp->post('none', 'a', PostKind::OutOfCharacter, 'Hi', $this->minutes(30)), SceneNotFound::class, 'No scene "none".');
        self::assertCount(4, $this->store->posts('free'));
    }

    public function testAPostIsDatedNoEarlierThanTheOpeningOfItsScene(): void
    {
        $this->conflict(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Early', $this->minutes(9)), 'A post in the scene "free" is dated at or after its last activity.');
        self::assertSame(1, $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'On time', $this->minutes(10))->sequence);
    }

    public function testAWhisperReachesItsRecipientsAndTheGameMaster(): void
    {
        $whisper = $this->pbp->post('turns', 'a', PostKind::Whisper, 'Psst.', $this->minutes(20), ['c']);
        $toGameMaster = $this->pbp->post('turns', 'b', PostKind::Whisper, 'Can I?', $this->minutes(21), ['gm']);
        $public = $this->pbp->post('turns', 'gm', PostKind::OutOfCharacter, 'Ready?', $this->minutes(22));

        self::assertEquals([$whisper, $toGameMaster, $public], $this->pbp->thread('turns', 'gm'));
        self::assertEquals([$whisper, $public], $this->pbp->thread('turns', 'a'));
        self::assertEquals([$toGameMaster, $public], $this->pbp->thread('turns', 'b'));
        self::assertEquals([$whisper, $public], $this->pbp->thread('turns', 'c'));
        $this->denied(fn (): mixed => $this->pbp->thread('free', 'c'), '"c" is not in the scene "free".');
        $this->fails(fn (): mixed => $this->pbp->thread('none', 'gm'), SceneNotFound::class, 'No scene "none".');
        $this->conflict(fn (): mixed => $this->pbp->post('free', 'a', PostKind::Whisper, 'Psst.', $this->minutes(30), ['c']), '"c" is not in the scene "free".');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::Whisper, 'Psst.', $this->minutes(30), ['a']), 'A whisper names its recipients, each once and never its author; another post names none.');
    }

    public function testDiceRollWhenThePostIsSent(): void
    {
        $post = $this->pbp->post('free', 'a', PostKind::InCharacter, "I swing. [roll]1D20+5[/roll]\nThen [ROLL]8d10c[>=6][/ROLL].", $this->minutes(20));
        $dice = new DiceRoller();
        $randomizer = new Randomizer(new Mt19937(7));
        $first = $dice->roll($dice->parse('1D20+5'), $randomizer);
        $second = $dice->roll($dice->parse('8d10c[>=6]'), $randomizer);

        self::assertEquals([new Roll('1D20+5', '1d20+5', $first->outputs(), $first->toArray()), new Roll('8d10c[>=6]', '8d10>=6', $second->outputs(), $second->toArray())], $post->rolls);
        self::assertSame([], $this->pbp->post('free', 'a', PostKind::OutOfCharacter, '[roll] no closing tag', $this->minutes(21))->rolls);
        self::assertCount(20, $this->pbp->post('free', 'a', PostKind::OutOfCharacter, str_repeat('[roll]1d4[/roll]', 20), $this->minutes(22))->rolls);

        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, str_repeat('[roll]1d4[/roll]', 21), $this->minutes(30)), 'A post rolls 20 dice expressions at most.');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, '[roll]2d[/roll]', $this->minutes(30)), 'The dice expression "2d" does not roll: '.$this->diceError('2d'));
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, '[roll] [/roll]', $this->minutes(30)), 'A dice expression is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, '[roll]'.str_repeat('1', 201).'[/roll]', $this->minutes(30)), 'A dice expression is UTF-8 text without control characters, 200 bytes at most, not blank.');
        self::assertCount(3, $this->store->posts('free'));
    }

    public function testAPostThatRolledIsNeverEditedAndAnEditRollsNothing(): void
    {
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Typo hree.', $this->minutes(20));
        $this->pbp->post('free', 'a', PostKind::InCharacter, 'Attack [roll]1d20[/roll]', $this->minutes(21));

        self::assertEquals(new Post('free', 1, 'a', PostKind::OutOfCharacter, 'Typo three.', $this->minutes(20), editedAt: $this->minutes(30)), $this->pbp->edit('free', 1, 'a', 'Typo three.', $this->minutes(30)));
        self::assertSame('Typo three.', $this->store->post('free', 1)?->body);
        $refused = 'A hidden post, a post that rolled dice, or an edit that writes a roll is refused: post again instead.';
        $this->conflict(fn (): mixed => $this->pbp->edit('free', 2, 'a', 'Attack again', $this->minutes(30)), $refused);
        $this->conflict(fn (): mixed => $this->pbp->edit('free', 1, 'a', 'Now [roll]1d20[/roll]', $this->minutes(30)), $refused);
        $this->denied(fn (): mixed => $this->pbp->edit('free', 1, 'b', 'Mine now', $this->minutes(30)), 'Only its author edits a post.');
        $this->fails(fn (): mixed => $this->pbp->edit('free', 9, 'a', 'Where?', $this->minutes(30)), PostNotFound::class, 'No post 9 in the scene "free".');
        $this->invalid(fn (): mixed => $this->pbp->edit('free', 1, 'a', 'Before', $this->minutes(19)), 'A post is edited after it is sent.');

        $this->pbp->hide('free', 1, 'gm', 'Off topic');
        $this->conflict(fn (): mixed => $this->pbp->edit('free', 1, 'a', 'Hidden', $this->minutes(30)), $refused);
        $this->pbp->archive('free', 'gm');
        $this->conflict(fn (): mixed => $this->pbp->edit('free', 1, 'a', 'Archived', $this->minutes(30)), 'The scene "free" is archived.');
    }

    public function testTheGameMasterHidesAPostFromThePlayers(): void
    {
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Spam', $this->minutes(20));

        self::assertEquals(new Post('free', 1, 'a', PostKind::OutOfCharacter, 'Spam', $this->minutes(20), hiddenBy: 'gm', hiddenReason: 'Spam'), $this->pbp->hide('free', 1, 'gm', 'Spam'));
        self::assertSame([], $this->pbp->thread('free', 'a'));
        self::assertCount(1, $this->pbp->thread('free', 'gm'));
        $this->fails(fn (): mixed => $this->pbp->hide('turns', 1, 'gm'), PostNotFound::class, 'No post 1 in the scene "turns".');
        $this->conflict(fn (): mixed => $this->pbp->hide('free', 1, 'gm'), 'The post 1 of the scene "free" is already hidden.');
        $this->denied(fn (): mixed => $this->pbp->hide('free', 1, 'a'), 'Only the game master of "g" does this.');
        $this->fails(fn (): mixed => $this->pbp->hide('none', 1, 'gm'), SceneNotFound::class, 'No scene "none".');
    }

    public function testLinksAreRefusedWhereTheGameSaysSo(): void
    {
        $this->pbp->createGame(new Game('strict', 'gm', 'No links', linksAllowed: false));
        $this->pbp->seat(new Player('strict', 'a', 'sheet-a', 'Hero a', $this->minutes(0)), 'gm');
        $this->pbp->openScene(new Scene('closed', 'strict', 'Closed', $this->minutes(0), ['a']), 'gm');

        self::assertSame('Read the www page', $this->pbp->post('closed', 'a', PostKind::OutOfCharacter, 'Read the www page', $this->minutes(1))->body);
        self::assertSame('Links: https://example.com', $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Links: https://example.com', $this->minutes(20))->body);

        foreach (['See https://example.com', 'See WWW.example.com', 'ftp://x', 'git+ssh://host'] as $body) {
            $this->invalid(fn (): mixed => $this->pbp->post('closed', 'a', PostKind::OutOfCharacter, $body, $this->minutes(2)), 'The game "strict" takes no link.');
        }

        $this->invalid(fn (): mixed => $this->pbp->edit('closed', 1, 'a', 'www.example.com', $this->minutes(2)), 'The game "strict" takes no link.');
    }

    public function testASceneHoldsTenThousandPosts(): void
    {
        $this->store->saveScene(new Scene('full', 'g', 'Full', $this->minutes(0), ['a'], turnSince: $this->minutes(0), posts: 9_999, revision: 1));
        self::assertSame(10_000, $this->pbp->post('full', 'a', PostKind::OutOfCharacter, 'Last', $this->minutes(1))->sequence);
        $this->invalid(fn (): mixed => $this->pbp->post('full', 'a', PostKind::OutOfCharacter, 'One more', $this->minutes(2)), 'A scene holds 10000 posts at most: open the next one.');
    }

    public function testPlayersSpeakInCharacterOneAfterTheOtherInAnOrderedScene(): void
    {
        self::assertEquals(new Turn('a', $this->minutes(10), $this->minutes(10 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(11)));
        self::assertNull($this->pbp->turn('free', $this->minutes(11)));
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'b', PostKind::InCharacter, 'Me first', $this->minutes(20)), 'It is not the turn of "b" in the scene "turns".');
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'b', PostKind::Emote, 'jumps in', $this->minutes(20)), 'It is not the turn of "b" in the scene "turns".');

        // Out of character, whispers and the game master wait for no turn, and leave it where it is.
        $this->pbp->post('turns', 'b', PostKind::OutOfCharacter, 'Waiting.', $this->minutes(20));
        $this->pbp->post('turns', 'gm', PostKind::InCharacter, 'The orc growls.', $this->minutes(21), npc: 'Orc');
        self::assertSame('a', $this->pbp->turn('turns', $this->minutes(22))?->member);

        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'I strike.', $this->minutes(30));
        self::assertEquals(new Turn('b', $this->minutes(30), $this->minutes(30 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(31)));
        $this->pbp->post('turns', 'b', PostKind::Emote, 'dodges', $this->minutes(40));
        $this->pbp->post('turns', 'c', PostKind::InCharacter, 'I cast.', $this->minutes(50));
        self::assertEquals(new Turn('a', $this->minutes(50), $this->minutes(50 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(51)));
        self::assertSame(0, $this->pbp->scene('turns')->turnIndex);
    }

    public function testTheTurnPassesOverAnAbsentPlayer(): void
    {
        $this->pbp->declareAbsence(new Absence('g', 'a', $this->minutes(0), $this->minutes(100)), $this->minutes(0));
        $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(0), $this->minutes(50)), $this->minutes(0));

        self::assertEquals(new Turn('c', $this->minutes(10), $this->minutes(10 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(20)));
        self::assertSame('b', $this->pbp->turn('turns', $this->minutes(60))?->member);
        self::assertSame('a', $this->pbp->turn('turns', $this->minutes(100))?->member);
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Back early', $this->minutes(20)), 'It is not the turn of "a" in the scene "turns".');

        $this->pbp->post('turns', 'c', PostKind::InCharacter, 'I go.', $this->minutes(20));
        self::assertSame('a', $this->pbp->scene('turns')->participants[$this->pbp->scene('turns')->turnIndex]);
        self::assertSame('b', $this->pbp->turn('turns', $this->minutes(60))?->member);

        $this->pbp->declareAbsence(new Absence('g', 'c', $this->minutes(0), $this->minutes(50)), $this->minutes(0));
        self::assertNull($this->pbp->turn('turns', $this->minutes(30)));
        $this->conflict(fn (): mixed => $this->pbp->skipTurn('turns', 'gm', $this->minutes(30)), 'Nobody holds a turn in the scene "turns".');
    }

    public function testATurnThatChangedIsNotSkipped(): void
    {
        $seen = $this->pbp->turn('turns', $this->minutes(40)) ?? self::fail('Nobody holds the turn.');
        self::assertSame('a', $seen->member);
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'At last.', $this->minutes(41));

        try {
            $this->pbp->skipTurn('turns', 'gm', $this->minutes(42), $seen->member);
            self::fail('The turn of "b" was passed.');
        } catch (TurnChanged $turnChanged) {
            self::assertSame('The turn changed in the scene "turns": it is now the turn of "b". No turn is passed.', $turnChanged->getMessage());
            self::assertEquals($this->pbp->turn('turns', $this->minutes(42)), $turnChanged->turn);
            self::assertSame(1, $this->pbp->scene('turns')->turnIndex);
        }

        self::assertSame(2, $this->pbp->skipTurn('turns', 'gm', $this->minutes(43), 'b', $this->minutes(41))->turnIndex);
        self::assertSame(0, $this->pbp->skipTurn('turns', 'gm', $this->minutes(44), 'c')->turnIndex);

        // The same player again, a round later.
        $this->fails(fn (): mixed => $this->pbp->skipTurn('turns', 'gm', $this->minutes(45), $seen->member, $seen->since), TurnChanged::class, 'The turn changed in the scene "turns": it is now the turn of "a". No turn is passed.');
        self::assertSame(1, $this->pbp->skipTurn('turns', 'gm', $this->minutes(45), 'a', $this->minutes(44))->turnIndex);
    }

    public function testTheGameMasterSkipsALateTurn(): void
    {
        $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(0), $this->minutes(100)), $this->minutes(0));

        self::assertEquals(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, turnIndex: 1, turnSince: $this->minutes(40), revision: 2), $this->pbp->skipTurn('turns', 'gm', $this->minutes(40)));
        self::assertEquals(new Turn('c', $this->minutes(40), $this->minutes(40 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(41)));
        self::assertSame(0, $this->pbp->skipTurn('turns', 'gm', $this->minutes(41))->turnIndex);
        self::assertSame(1, $this->pbp->skipTurn('turns', 'gm', $this->minutes(120))->turnIndex);

        $this->denied(fn (): mixed => $this->pbp->skipTurn('turns', 'a', $this->minutes(41)), 'Only the game master of "g" does this.');
        $this->conflict(fn (): mixed => $this->pbp->skipTurn('free', 'gm', $this->minutes(41)), 'Nobody holds a turn in the scene "free".');
    }

    public function testTheTurnFollowsTheParticipants(): void
    {
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(20));
        $this->pbp->uninvite('turns', 'b', 'gm');
        self::assertSame('c', $this->pbp->turn('turns', $this->minutes(21))?->member);

        $this->pbp->invite('turns', 'b', 'gm');
        self::assertSame(['a', 'c', 'b'], $this->pbp->scene('turns')->participants);
        $this->pbp->post('turns', 'c', PostKind::InCharacter, 'Go.', $this->minutes(22));
        self::assertSame('b', $this->pbp->turn('turns', $this->minutes(23))?->member);
        $this->pbp->post('turns', 'b', PostKind::InCharacter, 'Go.', $this->minutes(24));
        self::assertSame('a', $this->pbp->turn('turns', $this->minutes(25))?->member);
    }

    public function testAnArchivedSceneIsTakenUpAgain(): void
    {
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(20));

        self::assertEquals(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Archived, 1, $this->minutes(20), $this->minutes(20), 1, 3), $this->pbp->archive('turns', 'gm'));
        self::assertNull($this->pbp->turn('turns', $this->minutes(30)));
        $this->conflict(fn (): mixed => $this->pbp->archive('turns', 'gm'), 'The scene "turns" is archived.');
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'b', PostKind::InCharacter, 'Wait', $this->minutes(30)), 'The scene "turns" is archived.');
        $this->conflict(fn (): mixed => $this->pbp->reopen('turns', 'gm', $this->minutes(19)), 'The scene "turns" is taken up again once archived, after its last activity.');
        $this->denied(fn (): mixed => $this->pbp->reopen('turns', 'a', $this->minutes(30)), 'Only the game master of "g" does this.');
        $this->denied(fn (): mixed => $this->pbp->archive('free', 'a'), 'Only the game master of "g" does this.');

        self::assertEquals(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Open, 1, $this->minutes(20), $this->minutes(20), 1, 4), $this->pbp->reopen('turns', 'gm', $this->minutes(20)));
        $this->conflict(fn (): mixed => $this->pbp->reopen('turns', 'gm', $this->minutes(30)), 'The scene "turns" is taken up again once archived, after its last activity.');
        self::assertEquals(new Turn('b', $this->minutes(20), $this->minutes(20 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(30)));

        $this->pbp->archive('turns', 'gm');
        $this->pbp->reopen('turns', 'gm', $this->minutes(500));
        self::assertEquals(new Turn('b', $this->minutes(500), $this->minutes(500 + 24 * 60)), $this->pbp->turn('turns', $this->minutes(501)));
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'gm', PostKind::OutOfCharacter, 'Before', $this->minutes(499)), 'A post in the scene "turns" is dated at or after its last activity.');

        // A free post keeps the moment the turn began, here the reopening.
        $this->pbp->archive('free', 'gm');
        $this->pbp->reopen('free', 'gm', $this->minutes(600));
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Back.', $this->minutes(700));
        self::assertEquals($this->minutes(600), $this->pbp->scene('free')->turnSince);
    }

    public function testQuietScenesAreArchived(): void
    {
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Hi', $this->minutes(20));
        $thirtyDays = 30 * 24 * 60;

        self::assertSame([], $this->pbp->archiveQuiet('g', $this->minutes(10 + $thirtyDays - 1)));
        self::assertEquals([new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Archived, turnSince: $this->minutes(10), revision: 2)], $this->pbp->archiveQuiet('g', $this->minutes(10 + $thirtyDays)));
        self::assertSame(SceneStatus::Archived, $this->pbp->scene('turns')->status);
        self::assertSame([], $this->pbp->archiveQuiet('g', $this->minutes(20 + $thirtyDays - 1)));
        self::assertSame(['free'], array_map(static fn (Scene $scene): string => $scene->id, $this->pbp->archiveQuiet('g', $this->minutes(20 + $thirtyDays))));
        self::assertSame([], $this->pbp->archiveQuiet('g', $this->minutes(20 + 2 * $thirtyDays)));
        $this->fails(fn (): mixed => $this->pbp->archiveQuiet('none', $this->minutes(0)), GameNotFound::class, 'No game "none".');
    }

    public function testEachPlayerStandsAgainstThePace(): void
    {
        $day = 24 * 60;
        $statuses = static fn (array $list): array => array_map(static fn (PaceStatus $status): array => [$status->member, $status->lastPostAt?->format('i'), $status->dueAt, $status->absent, $status->late], $list);

        // Nobody has posted: the free scene waits for nobody, the ordered one waits for "a".
        self::assertEquals([['a', null, $this->minutes(10 + $day), false, false], ['b', null, null, false, false], ['c', null, null, false, false]], $statuses($this->pbp->pace('g', $this->minutes(11))));

        $this->pbp->post('free', 'gm', PostKind::OutOfCharacter, 'Where to?', $this->minutes(20));
        $this->pbp->post('free', 'b', PostKind::Whisper, 'Psst', $this->minutes(30), ['gm']);
        $this->pbp->post('free', 'b', PostKind::OutOfCharacter, 'Hidden', $this->minutes(31));
        $this->pbp->hide('free', 3, 'gm');
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(40));

        // "a" answered in the ordered scene but not yet in the free one, which waits for them since the game master's post.
        self::assertEquals([
            ['a', '40', $this->minutes(20 + $day), false, false],
            ['b', '31', $this->minutes(40 + $day), false, false],
            ['c', null, null, false, false],
        ], $statuses($this->pbp->pace('g', $this->minutes(20 + $day))));
        self::assertTrue($this->pbp->pace('g', $this->minutes(20 + $day + 1))[0]->late);

        // A whisper "a" does not read and a hidden post leave them waited for since the same post.
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Here.', $this->minutes(50));
        $this->pbp->post('free', 'gm', PostKind::Whisper, 'For b', $this->minutes(60), ['b']);
        $this->pbp->post('free', 'b', PostKind::OutOfCharacter, 'Hidden too', $this->minutes(61));
        $this->pbp->hide('free', 6, 'gm');
        self::assertNull($this->pbp->pace('g', $this->minutes(62))[0]->dueAt);
        self::assertEquals($this->minutes(40 + $day), $this->pbp->pace('g', $this->minutes(62))[1]->dueAt);

        $this->pbp->post('free', 'b', PostKind::OutOfCharacter, 'Seen', $this->minutes(70));
        self::assertEquals($this->minutes(70 + $day), $this->pbp->pace('g', $this->minutes(71))[0]->dueAt);
        self::assertEquals($this->minutes(40 + $day), $this->pbp->pace('g', $this->minutes(71))[1]->dueAt);

        // An absent player is never late, and their turn passes to the next player; an archived scene waits for nobody.
        $this->pbp->declareAbsence(new Absence('g', 'b', $this->minutes(0), $this->minutes(5 * $day)), $this->minutes(0));
        self::assertEquals([['a', '50', $this->minutes(70 + $day), false, true], ['b', '10', null, true, false], ['c', null, $this->minutes(40 + $day), false, true]], $statuses($this->pbp->pace('g', $this->minutes(3 * $day))));
        $this->pbp->archive('turns', 'gm');
        $this->pbp->archive('free', 'gm');
        self::assertEquals([['a', '50', null, false, false], ['b', '10', null, true, false], ['c', null, null, false, false]], $statuses($this->pbp->pace('g', $this->minutes(3 * $day))));
        $this->fails(fn (): mixed => $this->pbp->pace('none', $this->minutes(0)), GameNotFound::class, 'No game "none".');
    }

    public function testTheLastPostIsTheLatestAcrossTheScenes(): void
    {
        $this->pbp->post('turns', 'a', PostKind::OutOfCharacter, 'Later', $this->minutes(50));
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Earlier', $this->minutes(20));
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Earlier still', $this->minutes(30));

        self::assertEquals($this->minutes(50), $this->pbp->pace('g', $this->minutes(60))[0]->lastPostAt);
    }

    public function testAStoreRefusesAStaleScene(): void
    {
        $stale = $this->pbp->scene('free');
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'First', $this->minutes(20));

        $this->conflict(function () use ($stale): void { $this->store->addPost(new Post('free', 1, 'b', PostKind::OutOfCharacter, 'Also first', $this->minutes(20)), $stale->afterPost($this->minutes(20), 0, $this->minutes(10))); }, 'The scene "free" has changed since it was read: reload it and try again.');
        $this->conflict(function (): void { $this->store->saveScene(new Scene('fresh', 'g', 'Fresh', $this->minutes(0))); }, 'The scene "fresh" has changed since it was read: reload it and try again.');
        self::assertSame('First', $this->store->post('free', 1)?->body);
        self::assertNull($this->store->post('free', 2));
        self::assertSame([], $this->store->posts('none'));
    }

    public function testNobodyHoldsTheTurnWhileEveryParticipantIsAway(): void
    {
        foreach (['a', 'b', 'c'] as $member) {
            $this->pbp->declareAbsence(new Absence('g', $member, $this->minutes(0), $this->minutes(100)), $this->minutes(0));
        }

        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Still here', $this->minutes(20)), 'It is not the turn of "a" in the scene "turns".');
        self::assertSame([null, null, null], array_map(static fn (PaceStatus $status): ?DateTimeImmutable => $status->dueAt, $this->pbp->pace('g', $this->minutes(20))));
    }

    public function testAnOrderedSceneWithoutParticipantsHasNoTurn(): void
    {
        $this->pbp->openScene(new Scene('empty', 'g', 'Empty', $this->minutes(0), turnMode: TurnMode::Ordered), 'gm');

        self::assertNull($this->pbp->turn('empty', $this->minutes(1)));
        self::assertSame(1, $this->pbp->post('empty', 'gm', PostKind::OutOfCharacter, 'Anyone?', $this->minutes(1))->sequence);
    }

    public function testQuietScenesAreArchivedTogether(): void
    {
        $archived = $this->pbp->archiveQuiet('g', $this->minutes(10 + 30 * 24 * 60));

        self::assertSame(['free', 'turns'], array_map(static fn (Scene $scene): string => $scene->id, $archived));
    }

    public function testThePlayerIsDueForTheEarliestWait(): void
    {
        $this->pbp->post('free', 'gm', PostKind::OutOfCharacter, 'Anyone?', $this->minutes(15));
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(40));

        self::assertEquals($this->minutes(15 + 24 * 60), $this->pbp->pace('g', $this->minutes(41))[1]->dueAt);
    }

    public function testTheStoreKeepsEachGameApart(): void
    {
        $this->store->saveAbsence(new Absence('other', 'x', $this->minutes(0), $this->minutes(1)));
        $absence = new Absence('later', 'y', $this->minutes(0), $this->minutes(1));
        $this->store->saveAbsence($absence);
        $this->store->saveScene($scene = new Scene('elsewhere', 'later', 'Elsewhere', $this->minutes(0), revision: 1));

        self::assertSame([$absence], $this->store->absences('later'));
        self::assertSame([$scene], $this->store->scenes('later'));
        self::assertSame([], $this->store->scenes('none'));
    }

    public function testAPlayerTakenOutOfASceneNoLongerEditsTheirPosts(): void
    {
        $this->pbp->post('free', 'b', PostKind::OutOfCharacter, 'Mine.', $this->minutes(20));
        $this->pbp->uninvite('free', 'b', 'gm');

        $this->denied(fn (): mixed => $this->pbp->edit('free', 1, 'b', 'Changed.', $this->minutes(30)), '"b" is not in the scene "free".');
        $this->denied(fn (): mixed => $this->pbp->edit('free', 9, 'b', 'Where?', $this->minutes(30)), '"b" is not in the scene "free".');
        self::assertSame('Mine.', $this->store->post('free', 1)?->body);

        // The game master still edits their own posts.
        $this->pbp->post('free', 'gm', PostKind::OutOfCharacter, 'Typo.', $this->minutes(31));
        self::assertSame('Fixed.', $this->pbp->edit('free', 2, 'gm', 'Fixed.', $this->minutes(32))->body);
    }

    public function testAPlayerUnseatedLeavesTheScenesTakenUpAgain(): void
    {
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(20));
        $this->pbp->post('turns', 'b', PostKind::InCharacter, 'Go.', $this->minutes(21));
        $this->pbp->archive('turns', 'gm');
        $this->pbp->unseat('g', 'c', 'gm');

        // Archived, the scene still names "c", who no longer reads it.
        self::assertSame(['a', 'b', 'c'], $this->pbp->scene('turns')->participants);
        $this->denied(fn (): mixed => $this->pbp->thread('turns', 'c'), '"c" is not in the scene "turns".');
        self::assertSame([], $this->pbp->scenes('g', 'c'));

        // The turn rested with "c": it passes to whoever now holds their place.
        $reopened = $this->pbp->reopen('turns', 'gm', $this->minutes(30));
        self::assertSame(['a', 'b'], $reopened->participants);
        self::assertSame(0, $reopened->turnIndex);
        self::assertSame(['a', 'b'], $this->pbp->scene('turns')->participants);
        $this->denied(fn (): mixed => $this->pbp->post('turns', 'c', PostKind::OutOfCharacter, 'Back?', $this->minutes(31)), '"c" is not in the scene "turns".');
        $this->denied(fn (): mixed => $this->pbp->thread('turns', 'c'), '"c" is not in the scene "turns".');
        $this->conflict(fn (): mixed => $this->pbp->post('turns', 'a', PostKind::Whisper, 'Psst.', $this->minutes(31), ['c']), '"c" is not in the scene "turns".');

        // Seated again, they come back by invitation only.
        $this->pbp->seat(new Player('g', 'c', 'sheet-c', 'Hero c', $this->minutes(31)), 'gm');
        $this->denied(fn (): mixed => $this->pbp->thread('turns', 'c'), '"c" is not in the scene "turns".');
        self::assertSame(['a', 'b', 'c'], $this->pbp->invite('turns', 'c', 'gm')->participants);
    }

    public function testAnArchivedSceneKeepsTheTurnOfItsSeatedPlayers(): void
    {
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'Go.', $this->minutes(20));
        $this->pbp->archive('turns', 'gm');
        $this->pbp->uninvite('free', 'a', 'gm');
        $this->pbp->unseat('g', 'a', 'gm');

        $reopened = $this->pbp->reopen('turns', 'gm', $this->minutes(30));
        self::assertSame(['b', 'c'], $reopened->participants);
        self::assertSame(0, $reopened->turnIndex);
        self::assertSame('b', $this->pbp->turn('turns', $this->minutes(31))?->member);
    }

    public function testThePostIsBoundedBeforeItsDiceAreRead(): void
    {
        $tooLong = str_repeat('[roll]1d4[/roll]', 1_251);
        $shape = 'The body of a post is UTF-8 text without control characters, 20000 bytes at most, not blank.';

        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, $tooLong, $this->minutes(20)), $shape);
        $this->invalid(fn (): mixed => $this->pbp->post('none', 'a', PostKind::OutOfCharacter, "Bell\x07", $this->minutes(20)), $shape);
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Short.', $this->minutes(20));
        $this->invalid(fn (): mixed => $this->pbp->edit('free', 1, 'a', $tooLong, $this->minutes(30)), $shape);
        $this->invalid(fn (): mixed => $this->pbp->edit('none', 1, 'a', '', $this->minutes(30)), $shape);

        // The 21st roll stops the reading, before an expression that would not roll.
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, str_repeat('[roll]1d4[/roll]', 20).'[roll]2d[/roll]', $this->minutes(30)), 'A post rolls 20 dice expressions at most.');
        self::assertCount(2, $this->pbp->post('free', 'a', PostKind::OutOfCharacter, '[roll]1d4[/roll] and [roll]1d6[/roll]', $this->minutes(30))->rolls);

        // A tag opened inside another belongs to it: the reading goes on after the whole tag, which counts once.
        $this->invalid(fn (): mixed => $this->pbp->post('free', 'a', PostKind::OutOfCharacter, str_repeat('[roll]d[roll][/roll]', 11), $this->minutes(30)), 'The dice expression "d[roll]" does not roll: '.$this->diceError('d[roll]'));
    }

    public function testAPlayerReadsTheCountersOfTheScenesAsTheyReadTheThread(): void
    {
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Hello.', $this->minutes(20));
        $this->pbp->post('free', 'gm', PostKind::Whisper, 'For a.', $this->minutes(30), ['a']);

        $before = $this->pbp->scenes('g', 'b')[0];

        self::assertEquals(new Scene('free', 'g', 'The inn', $this->minutes(10), ['a', 'b'], turnSince: $this->minutes(10), lastActivityAt: $this->minutes(20), posts: 1), $before);
        self::assertEquals(new Scene('free', 'g', 'The inn', $this->minutes(10), ['a', 'b'], turnSince: $this->minutes(10), lastActivityAt: $this->minutes(30), posts: 2), $this->pbp->scenes('g', 'a')[0]);
        self::assertEquals($this->pbp->scene('free'), $this->pbp->scenes('g', 'gm')[0]);

        // Whispers to others leave what "b" reads unchanged; a hidden post too.
        $this->pbp->post('free', 'a', PostKind::Whisper, 'Back.', $this->minutes(40), ['gm']);
        $this->pbp->post('free', 'a', PostKind::OutOfCharacter, 'Spam', $this->minutes(41));
        $this->pbp->hide('free', 4, 'gm');
        self::assertEquals($before, $this->pbp->scenes('g', 'b')[0]);
        self::assertSame(5, $this->pbp->scene('free')->revision);

        // A reopening after the whispers shows, and so does a scene with no post read.
        $this->pbp->archive('free', 'gm');
        $this->pbp->reopen('free', 'gm', $this->minutes(50));
        self::assertEquals($this->minutes(50), $this->pbp->scenes('g', 'b')[0]->lastActivityAt);
        $this->pbp->post('turns', 'a', PostKind::Whisper, 'Only gm.', $this->minutes(20), ['gm']);
        self::assertEquals(new Scene('turns', 'g', 'The fight', $this->minutes(10), ['a', 'b', 'c'], TurnMode::Ordered, turnSince: $this->minutes(10)), $this->pbp->scenes('g', 'c')[0]);
    }

    public function testTheGameMasterKeepsWhereTheStoryStands(): void
    {
        $this->pbp->post('turns', 'a', PostKind::InCharacter, 'I draw my sword.', $this->minutes(11));
        $before = $this->pbp->scene('turns');

        $summarized = $this->pbp->summarize('turns', "The bandits hold the bridge.\nBen is hurt.", 'gm');

        self::assertSame($summarized, $this->store->scene('turns'));
        self::assertSame("The bandits hold the bridge.\nBen is hurt.", $summarized->summary);
        self::assertSame($before->revision + 1, $summarized->revision);
        self::assertEquals([$before->turnIndex, $before->turnSince, $before->lastActivityAt, $before->posts], [$summarized->turnIndex, $summarized->turnSince, $summarized->lastActivityAt, $summarized->posts]);
        self::assertSame($summarized->summary, $this->pbp->scenes('g', 'c')[0]->summary);
        self::assertSame('', $this->pbp->scenes('g', 'a')[0]->summary);

        $this->pbp->post('turns', 'b', PostKind::InCharacter, 'I fall back.', $this->minutes(12));
        self::assertSame($summarized->summary, $this->pbp->archive('turns', 'gm')->summary);
        self::assertSame('Ben is safe.', $this->pbp->summarize('turns', 'Ben is safe.', 'gm')->summary);
        self::assertFalse($this->pbp->scene('turns')->isOpen());
        self::assertSame('', $this->pbp->summarize('turns', '', 'gm')->summary);
    }

    public function testASummaryIsTheGameMastersAndKeepsTheRulesOfTheGame(): void
    {
        $this->denied(fn (): mixed => $this->pbp->summarize('free', 'Mine now.', 'a'), 'Only the game master of "g" does this.');
        $this->fails(fn (): mixed => $this->pbp->summarize('none', 'Nothing.', 'gm'), SceneNotFound::class, 'No scene "none".');
        $this->invalid(fn (): mixed => $this->pbp->summarize('free', ' ', 'gm'), 'The summary of a scene is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        $this->invalid(fn (): mixed => $this->pbp->summarize('free', str_repeat('a', 2_001), 'gm'), 'The summary of a scene is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        self::assertSame('', $this->pbp->scene('free')->summary);
        self::assertSame(2_000, \strlen($this->pbp->summarize('free', str_repeat('a', 2_000), 'gm')->summary));

        $this->pbp->createGame(new Game('plain', 'gm', 'No links', linksAllowed: false));
        self::assertSame('It begins.', $this->pbp->openScene(new Scene('start', 'plain', 'Start', $this->minutes(0), summary: 'It begins.'), 'gm')->summary);
        $refusal = 'The game "plain" takes no link.';
        $this->invalid(fn (): mixed => $this->pbp->summarize('start', 'See https://example.com', 'gm'), $refusal);
        $this->invalid(fn (): mixed => $this->pbp->openScene(new Scene('next', 'plain', 'Next', $this->minutes(0), summary: 'See https://example.com'), 'gm'), $refusal);
        self::assertSame('It begins.', $this->pbp->scene('start')->summary);
        self::assertNull($this->store->scene('next'));
    }

    private function diceError(string $notation): string
    {
        try {
            new DiceRoller()->parse($notation);
        } catch (Throwable $throwable) {
            return $throwable->getMessage();
        }

        return '';
    }

    private function minutes(int $minutes): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-10 12:00 UTC')->modify(\sprintf('%+d minutes', $minutes));
    }

    /**
     * @param Closure(): mixed $action
     */
    private function conflict(Closure $action, string $message): void
    {
        $this->fails($action, PbpConflict::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function denied(Closure $action, string $message): void
    {
        $this->fails($action, NotAllowed::class, $message);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function invalid(Closure $action, string $message): void
    {
        $this->fails($action, InvalidPbp::class, $message);
    }

    /**
     * @param Closure(): mixed        $action
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $action, string $class, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected '.$class.': '.$message);
    }

    public function testATurnLastsItsHoursWhenTheClocksGoBack(): void
    {
        $since = new DateTimeImmutable('2026-11-01T01:45:00-04:00')->setTimezone(new DateTimeZone('America/Toronto'));
        $this->pbp->openScene(new Scene('night', 'g', 'Night', $since, ['a'], TurnMode::Ordered), 'gm');
        $turn = $this->pbp->turn('night', $since);

        self::assertSame($since->getTimestamp() + 24 * 3_600, $turn?->dueAt->getTimestamp());
    }
}

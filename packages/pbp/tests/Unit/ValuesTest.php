<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Tests\Unit;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Pbp\Absence;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Internal\Guard;
use Tilttek\Pbp\PaceStatus;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\Post;
use Tilttek\Pbp\PostKind;
use Tilttek\Pbp\Roll;
use Tilttek\Pbp\Scene;
use Tilttek\Pbp\SceneStatus;
use Tilttek\Pbp\Turn;
use Tilttek\Pbp\TurnMode;

#[CoversClass(Game::class)]
#[CoversClass(Player::class)]
#[CoversClass(Absence::class)]
#[CoversClass(Roll::class)]
#[CoversClass(Turn::class)]
#[CoversClass(PaceStatus::class)]
#[CoversClass(Scene::class)]
#[CoversClass(Post::class)]
#[CoversClass(PostKind::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidPbp::class)]
final class ValuesTest extends TestCase
{
    public function testAGameKeepsItsPaceAndItsRules(): void
    {
        $game = new Game('g', 'gm', 'Night falls');

        self::assertSame(['g', 'gm', 'Night falls', 24, 30, true], [$game->id, $game->gameMaster, $game->title, $game->paceHours, $game->archiveAfterDays, $game->linksAllowed]);
        self::assertSame(720, new Game('g', 'gm', str_repeat('t', 200), 720, 365, false)->paceHours);
        self::assertSame(1, new Game('g', 'gm', 't', 1, 1)->archiveAfterDays);

        $this->invalid(static fn (): Game => new Game('1g', 'gm', 't'), 'The identifier of a game is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(static fn (): Game => new Game('g', 'g m', 't'), 'The identifier of a game master is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', ' '), 'The title of a game is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', str_repeat('t', 201)), 'The title of a game is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', 't', 0), 'The pace of a game, in hours is between 1 and 720.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', 't', 721), 'The pace of a game, in hours is between 1 and 720.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', 't', 24, 0), 'The days a quiet scene stays open is between 1 and 365.');
        $this->invalid(static fn (): Game => new Game('g', 'gm', 't', 24, 366), 'The days a quiet scene stays open is between 1 and 365.');
    }

    public function testAPlayerComesWithTheirCharacter(): void
    {
        $player = new Player('g', 'p1', 'sheet-1', str_repeat('n', 100), $this->minutes(0));

        self::assertSame(['g', 'p1', 'sheet-1'], [$player->game, $player->member, $player->character]);
        $this->invalid(fn (): Player => new Player('', 'p1', 'c', 'Ana', $this->minutes(0)), 'The identifier of a game is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Player => new Player('g', '', 'c', 'Ana', $this->minutes(0)), 'The identifier of a member is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Player => new Player('g', 'p1', '', 'Ana', $this->minutes(0)), 'The identifier of a character is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Player => new Player('g', 'p1', 'c', str_repeat('n', 101), $this->minutes(0)), 'The name of a character is UTF-8 text without control characters, 100 bytes at most, not blank.');
    }

    public function testTheSameAbsenceIsTheSameMemberSpanAndReason(): void
    {
        $absence = new Absence('g', 'p1', $this->minutes(10), $this->minutes(20), 'Away');

        self::assertTrue($absence->sameAs(new Absence('g', 'p1', $this->minutes(10)->setTimezone(new DateTimeZone('America/Montreal')), $this->minutes(20), 'Away')));
        self::assertFalse($absence->sameAs(new Absence('h', 'p1', $this->minutes(10), $this->minutes(20), 'Away')));
        self::assertFalse($absence->sameAs(new Absence('g', 'p2', $this->minutes(10), $this->minutes(20), 'Away')));
        self::assertFalse($absence->sameAs(new Absence('g', 'p1', $this->minutes(9), $this->minutes(20), 'Away')));
        self::assertFalse($absence->sameAs(new Absence('g', 'p1', $this->minutes(10), $this->minutes(21), 'Away')));
        self::assertFalse($absence->sameAs(new Absence('g', 'p1', $this->minutes(10), $this->minutes(20), 'Gone')));
    }

    public function testAnAbsenceCoversFromItsStartToBeforeItsEnd(): void
    {
        $absence = new Absence('g', 'p1', $this->minutes(10), $this->minutes(20), str_repeat('r', 500));

        self::assertFalse($absence->covers($this->minutes(9)));
        self::assertTrue($absence->covers($this->minutes(10)));
        self::assertTrue($absence->covers($this->minutes(19)));
        self::assertFalse($absence->covers($this->minutes(20)));
        self::assertSame('', new Absence('g', 'p1', $this->minutes(0), $this->minutes(1))->reason);

        $this->invalid(fn (): Absence => new Absence('g', 'p1', $this->minutes(10), $this->minutes(10)), 'An absence ends after it starts.');
        $this->invalid(fn (): Absence => new Absence('-', 'p1', $this->minutes(0), $this->minutes(1)), 'The identifier of a game is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Absence => new Absence('g', '-', $this->minutes(0), $this->minutes(1)), 'The identifier of a member is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Absence => new Absence('g', 'p1', $this->minutes(0), $this->minutes(1), str_repeat('r', 501)), 'The reason of an absence is UTF-8 text without control characters, 500 bytes at most.');
    }

    public function testARollKeepsItsNotationAndItsDice(): void
    {
        $roll = new Roll(str_repeat('1', 200), str_repeat('1', 800), [3], [['total' => 3]]);

        self::assertSame([[3], [['total' => 3]]], [$roll->outputs, $roll->detail]);
        self::assertSame([], new Roll('1d6', '1d6', [2])->detail);
        $this->invalid(static fn (): Roll => new Roll(str_repeat('1', 201), '1', []), 'A dice expression is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->invalid(static fn (): Roll => new Roll('1', str_repeat('1', 801), []), 'The canonical form of a dice expression is UTF-8 text without control characters, 800 bytes at most, not blank.');
    }

    public function testATurnIsLateOnlyAfterItsDueTime(): void
    {
        $turn = new Turn('p1', $this->minutes(0), $this->minutes(24 * 60));

        self::assertFalse($turn->isLate($this->minutes(24 * 60)));
        self::assertTrue($turn->isLate($this->minutes(24 * 60 + 1)));
        self::assertEquals(['p1', $this->minutes(0)], [$turn->member, $turn->since]);
    }

    public function testAPaceStatusSaysWhereAPlayerStands(): void
    {
        $status = new PaceStatus('p1', null, $this->minutes(5), false, true);

        self::assertSame(['p1', null, false, true], [$status->member, $status->lastPostAt, $status->absent, $status->late]);
    }

    public function testASceneHoldsTogether(): void
    {
        $twenty = array_map(static fn (int $index): string => 'p'.$index, range(1, 20));
        $scene = new Scene('s', 'g', str_repeat('t', 200), $this->minutes(0), $twenty, TurnMode::Ordered, turnIndex: 19, posts: 10_000);

        self::assertSame([SceneStatus::Open, 0, null], [$scene->status, $scene->revision, $scene->lastActivityAt]);
        self::assertTrue($scene->isOpen());
        self::assertTrue($scene->isParticipant('p20'));
        self::assertFalse($scene->isParticipant('p21'));
        self::assertEquals($this->minutes(0), $scene->lastActivity());
        self::assertSame(0, new Scene('s', 'g', 't', $this->minutes(0))->turnIndex);

        $summarized = $scene->summarized("They reached\nthe bridge.");
        self::assertSame(["They reached\nthe bridge.", 1, ''], [$summarized->summary, $summarized->revision, $summarized->summarized('')->summary]);
        self::assertSame($summarized->summary, $summarized->archived()->summary);
        $this->invalid(static fn (): Scene => $scene->summarized(' '), 'The summary of a scene is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        self::assertSame($summarized->summary, $summarized->readAs(0, null)->summary);
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), [...$twenty, 'p21']), 'The participants of a scene is between 0 and 20.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), ['p1', 'p1']), 'A scene invites each participant once.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), ['p1'], turnIndex: 1), 'The turn of a scene is between 0 and 0.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), turnIndex: 1), 'The turn of a scene is between 0 and 0.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), turnIndex: -1), 'The turn of a scene is between 0 and 0.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), posts: 10_001), 'The posts of a scene is between 0 and 10000.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), posts: -1), 'The posts of a scene is between 0 and 10000.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), revision: -1), 'The revision of a scene is between 0 and '.\PHP_INT_MAX.'.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', 't', $this->minutes(0), ['-']), 'The identifier of a participant is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Scene => new Scene('-', 'g', 't', $this->minutes(0)), 'The identifier of a scene is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Scene => new Scene('s', '-', 't', $this->minutes(0)), 'The identifier of a game is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Scene => new Scene('s', 'g', str_repeat('t', 201), $this->minutes(0)), 'The title of a scene is UTF-8 text without control characters, 200 bytes at most, not blank.');
    }

    public function testASceneMovesOnOneRevisionAtATime(): void
    {
        $scene = new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, turnIndex: 1, turnSince: $this->minutes(1), revision: 3);

        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, turnIndex: 2, turnSince: $this->minutes(5), lastActivityAt: $this->minutes(5), posts: 1, revision: 4), $scene->afterPost($this->minutes(5), 2, $this->minutes(5)));
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, turnIndex: 0, turnSince: $this->minutes(7), revision: 4), $scene->turnPassed(0, $this->minutes(7)));
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Archived, 1, $this->minutes(1), revision: 4), $scene->archived());
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Open, 1, $this->minutes(9), $this->minutes(9), revision: 5), $scene->archived()->reopened($this->minutes(9), ['a', 'b', 'c']));
        self::assertEquals($this->minutes(9), $scene->archived()->reopened($this->minutes(9), ['a', 'b', 'c'])->lastActivity());
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['b', 'c'], TurnMode::Ordered, SceneStatus::Open, 0, $this->minutes(9), $this->minutes(9), revision: 5), $scene->archived()->reopened($this->minutes(9), ['b', 'c']));
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'c'], TurnMode::Ordered, SceneStatus::Open, 1, $this->minutes(9), $this->minutes(9), revision: 5), $scene->archived()->reopened($this->minutes(9), ['a', 'c']));

        // As a player reads it: the counters they are given, and no revision.
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, turnIndex: 1, turnSince: $this->minutes(1), lastActivityAt: $this->minutes(3), posts: 2), $scene->afterPost($this->minutes(4), 1, $this->minutes(1))->readAs(2, $this->minutes(3)));
        self::assertEquals(new Scene('s', 'g', 'Title', $this->minutes(0), ['a', 'b', 'c'], TurnMode::Ordered, SceneStatus::Archived, 1, $this->minutes(1)), $scene->archived()->readAs(0, null));
        self::assertEquals($this->minutes(12), $scene->afterPost($this->minutes(11), 0, $this->minutes(11))->afterPost($this->minutes(12), 0, $this->minutes(12))->lastActivityAt);

        // The turn stays with "b" wherever "b" now stands; it passes to whoever takes the place of a participant who leaves.
        self::assertSame(0, $scene->withParticipants(['b', 'c'])->turnIndex);
        self::assertSame(1, $scene->withParticipants(['a', 'c'])->turnIndex);
        self::assertSame(0, $scene->withParticipants(['a'])->turnIndex);
        self::assertSame(0, $scene->withParticipants([])->turnIndex);
        self::assertSame(4, $scene->withParticipants(['a', 'c'])->revision);
        self::assertSame(['a', 'c'], $scene->withParticipants(['a', 'c'])->participants);
        self::assertSame(0, new Scene('s', 'g', 't', $this->minutes(0))->withParticipants(['a'])->turnIndex);
    }

    public function testAPostHoldsTogether(): void
    {
        $roll = new Roll('1d6', '1d6', [4]);
        $post = new Post('s', 10_000, 'p1', PostKind::InCharacter, str_repeat('b', 20_000), $this->minutes(0), 'c1', 'Ana', rolls: array_fill(0, 20, $roll), silent: true);

        self::assertSame([10_000, 'c1', 'Ana', true, null, false], [$post->sequence, $post->character, $post->characterName, $post->silent, $post->editedAt, $post->isHidden()]);
        self::assertSame("Line\nline", new Post('s', 1, 'gm', PostKind::OutOfCharacter, "Line\nline", $this->minutes(0))->body);
        self::assertFalse(new Post('s', 1, 'gm', PostKind::OutOfCharacter, 'b', $this->minutes(0))->silent);
        self::assertSame('Ana', new Post('s', 1, 'p1', PostKind::Emote, 'nods', $this->minutes(0), characterName: 'Ana')->characterName);
        self::assertCount(20, new Post('s', 1, 'p0', PostKind::Whisper, 'psst', $this->minutes(0), recipients: array_map(static fn (int $index): string => 'p'.$index, range(1, 20)))->recipients);

        $invalidKind = 'A post in character or an emote names who speaks; a post out of character or a whisper names no character.';
        $invalidWhisper = 'A whisper names its recipients, each once and never its author; another post names none.';
        $this->invalid(fn (): Post => new Post('s', 0, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0)), 'The place of a post in its scene is between 1 and 10000.');
        $this->invalid(fn (): Post => new Post('s', 10_001, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0)), 'The place of a post in its scene is between 1 and 10000.');
        $this->invalid(fn (): Post => new Post('-', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0)), 'The identifier of a scene is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Post => new Post('s', 1, '-', PostKind::OutOfCharacter, 'b', $this->minutes(0)), 'The identifier of the author of a post is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, ' ', $this->minutes(0)), 'The body of a post is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, str_repeat('b', 20_001), $this->minutes(0)), 'The body of a post is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, "a\tb", $this->minutes(0)), 'The body of a post is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), rolls: array_fill(0, 21, $roll)), 'The dice rolls of a post is between 0 and 20.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p0', PostKind::Whisper, 'b', $this->minutes(0), recipients: array_map(static fn (int $index): string => 'p'.$index, range(1, 21))), 'The recipients of a whisper is between 0 and 20.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::InCharacter, 'b', $this->minutes(0), '-', 'Ana'), 'The identifier of a character is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::InCharacter, 'b', $this->minutes(0), 'c', str_repeat('n', 101)), 'The name of a character is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::InCharacter, 'b', $this->minutes(0)), $invalidKind);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::Emote, 'b', $this->minutes(0), 'c'), $invalidKind);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), characterName: 'Ana'), $invalidKind);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), 'c'), $invalidKind);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::Whisper, 'b', $this->minutes(0)), $invalidWhisper);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), recipients: ['p2']), $invalidWhisper);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::Whisper, 'b', $this->minutes(0), recipients: ['p2', 'p2']), $invalidWhisper);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::Whisper, 'b', $this->minutes(0), recipients: ['p2', 'p1']), $invalidWhisper);
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::Whisper, 'b', $this->minutes(0), recipients: ['-']), 'The identifier of a recipient is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(1), editedAt: $this->minutes(0)), 'A post is edited after it is sent.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), hiddenReason: 'Spam'), 'Only a hidden post has a reason to be hidden.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), hiddenBy: '-'), 'The identifier of a game master is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(fn (): Post => new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $this->minutes(0), hiddenBy: 'gm', hiddenReason: str_repeat('r', 501)), 'The reason a post is hidden is UTF-8 text without control characters, 500 bytes at most.');
    }

    public function testAPostIsEditedAndHiddenInPlace(): void
    {
        $post = new Post('s', 3, 'p1', PostKind::Whisper, 'Before', $this->minutes(0), recipients: ['p2'], silent: true);
        $edited = $post->edited('After', $this->minutes(0));

        self::assertEquals(new Post('s', 3, 'p1', PostKind::Whisper, 'After', $this->minutes(0), recipients: ['p2'], silent: true, editedAt: $this->minutes(0)), $edited);
        self::assertEquals(new Post('s', 3, 'p1', PostKind::Whisper, 'After', $this->minutes(0), recipients: ['p2'], silent: true, editedAt: $this->minutes(0), hiddenBy: 'gm', hiddenReason: str_repeat('r', 500)), $edited->hidden('gm', str_repeat('r', 500)));
        self::assertTrue($post->hidden('gm', '')->isHidden());
        self::assertEquals(new Post('s', 3, 'p1', PostKind::InCharacter, 'Now', $this->minutes(0), 'c', 'Ana', rolls: [new Roll('1d4', '1d4', [1])], editedAt: $this->minutes(1), hiddenBy: 'gm', hiddenReason: 'r'), new Post('s', 3, 'p1', PostKind::InCharacter, 'Then', $this->minutes(0), 'c', 'Ana', rolls: [new Roll('1d4', '1d4', [1])], hiddenBy: 'gm', hiddenReason: 'r')->edited('Now', $this->minutes(1)));
    }

    /**
     * @param list<string> $readers
     */
    #[DataProvider('readers')]
    public function testWhoReadsAPost(Post $post, array $readers): void
    {
        $actual = array_values(array_filter(['gm', 'p1', 'p2', 'p3'], static fn (string $member): bool => $post->isReadBy($member, 'gm')));

        self::assertSame($readers, $actual);
    }

    /**
     * @return iterable<string, array{Post, list<string>}>
     */
    public static function readers(): iterable
    {
        $at = new DateTimeImmutable('2026-12-10 12:00 UTC');

        yield 'a post in character' => [new Post('s', 1, 'p1', PostKind::InCharacter, 'b', $at, 'c', 'Ana'), ['gm', 'p1', 'p2', 'p3']];
        yield 'a whisper' => [new Post('s', 1, 'p1', PostKind::Whisper, 'b', $at, recipients: ['p2']), ['gm', 'p1', 'p2']];
        yield 'a whisper of the game master' => [new Post('s', 1, 'gm', PostKind::Whisper, 'b', $at, recipients: ['p3']), ['gm', 'p3']];
        yield 'a hidden post' => [new Post('s', 1, 'p1', PostKind::OutOfCharacter, 'b', $at, hiddenBy: 'gm'), ['gm']];
        yield 'a hidden whisper' => [new Post('s', 1, 'p1', PostKind::Whisper, 'b', $at, recipients: ['p2'], hiddenBy: 'gm'), ['gm']];
    }

    public function testWhichKindsSpeakAsACharacter(): void
    {
        self::assertSame([true, false, true, false], array_map(static fn (PostKind $kind): bool => $kind->isInCharacter(), PostKind::cases()));
    }

    public function testTheGuardTakesLineFeedsOnlyWhereAsked(): void
    {
        self::assertSame("a\nb", Guard::text("a\nb", 3, 'Text', lines: true));
        self::assertSame('', Guard::text('', 3, 'Text', blank: true));
        self::assertSame('é', Guard::text('é', 2, 'Text'));
        self::assertSame('a', Guard::identifier('a', 'x'));
        self::assertSame(str_repeat('a', 128), Guard::identifier(str_repeat('a', 128), 'x'));
        self::assertSame(5, Guard::range(5, 5, 5, 'x'));

        $this->invalid(static fn (): string => Guard::text("a\nb", 3, 'Text'), 'Text is UTF-8 text without control characters, 3 bytes at most, not blank.');
        $this->invalid(static fn (): string => Guard::text('é', 1, 'Text'), 'Text is UTF-8 text without control characters, 1 bytes at most, not blank.');
        $this->invalid(static fn (): string => Guard::text("\xFF", 3, 'Text'), 'Text is UTF-8 text without control characters, 3 bytes at most, not blank.');
        $this->invalid(static fn (): string => Guard::text("a\r", 3, 'Text', lines: true), 'Text is UTF-8 text without control characters, 3 bytes at most, not blank.');
        $this->invalid(static fn (): string => Guard::identifier(str_repeat('a', 129), 'x'), 'The identifier of x is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(static fn (): string => Guard::identifier("a\n", 'x'), 'The identifier of x is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->invalid(static fn (): string => Guard::identifier('a@b', 'x'), 'The identifier of x is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    private function minutes(int $minutes): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-10 12:00 UTC')->modify(\sprintf('%+d minutes', $minutes));
    }

    /**
     * @param Closure(): mixed $action
     */
    private function invalid(Closure $action, string $message): void
    {
        try {
            $action();
        } catch (InvalidPbp $invalidPbp) {
            self::assertSame($message, $invalidPbp->getMessage());

            return;
        }

        self::fail('Expected InvalidPbp: '.$message);
    }
}

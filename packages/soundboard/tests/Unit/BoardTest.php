<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\EffectLimits;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Exception\PlayRefused;
use Tilttek\Soundboard\PlayPolicy;

#[CoversClass(Board::class)]
#[CoversClass(PlayPolicy::class)]
#[CoversClass(PlayRefused::class)]
#[CoversClass(InvalidSound::class)]
final class BoardTest extends TestCase
{
    public function testThePolicyLetsTheGameMasterAndTheNamedPlayersPlay(): void
    {
        $policy = new PlayPolicy('gm', ['ana', 'ana', 'bob']);

        self::assertSame('gm', $policy->gameMaster);
        self::assertSame(['ana', 'bob'], $policy->players);
        self::assertFalse($policy->everyone);
        self::assertTrue($policy->allows('gm'));
        self::assertTrue($policy->allows('bob'));
        self::assertFalse($policy->allows('eve'));
        self::assertTrue(new PlayPolicy('gm', everyone: true)->allows('eve'));
        self::assertSame([], new PlayPolicy('gm')->players);
    }

    public function testAPolicyRefusesAnEmptyIdentifier(): void
    {
        $this->expectExceptionObject(InvalidSound::because('A player identifier is 1 to 128 characters on one line, not "".'));

        new PlayPolicy('gm', ['']);
    }

    public function testAPolicyRefusesAnIdentifierLongerThan128Characters(): void
    {
        self::assertSame(str_repeat('p', 128), new PlayPolicy(str_repeat('p', 128))->gameMaster);

        $this->expectException(InvalidSound::class);

        new PlayPolicy(str_repeat('p', 129));
    }

    public function testAnAllowedPlayerGetsTheSoundTheyAskFor(): void
    {
        $roar = new Effect('roar', 'Roar', 'roar.ogg', 1_000, 1_000);
        $board = new Board(new PlayPolicy('gm', ['ana']), effects: [$roar]);

        self::assertSame($roar, $board->play('roar', 'ana'));
        self::assertSame($roar, $board->play('roar', 'gm'));
        self::assertSame(5_200, $board->limits->milliseconds);
    }

    public function testAPlayerTheBoardDoesNotAllowIsRefusedBeforeTheKeyIsLookedUp(): void
    {
        $board = new Board(new PlayPolicy('gm'));

        $this->expectExceptionObject(new PlayRefused('The board does not let "eve" play "missing".'));

        $board->play('missing', 'eve');
    }

    public function testAnUnknownSoundIsRefused(): void
    {
        $board = new Board(new PlayPolicy('gm'));

        $this->expectExceptionObject(InvalidSound::because('The board holds no sound "missing".'));

        $board->play('missing', 'gm');
    }

    public function testSoundsJoinReplaceAndLeaveWithoutChangingTheBoardTheyCameFrom(): void
    {
        $board = new Board(new PlayPolicy('gm'));
        $roar = new Effect('roar', 'Roar', 'roar.ogg', 1, 1);
        $door = new Effect('door', 'Door', 'door.ogg', 1, 1);
        $louder = new Effect('roar', 'Louder roar', 'roar2.ogg', 1, 1);

        $full = $board->with($roar)->with($door);
        self::assertSame([], $board->effects());
        self::assertSame([$roar, $door], $full->effects());
        self::assertSame([$louder, $door], $full->with($louder)->effects());
        self::assertSame([$door], $full->without('roar')->effects());
        self::assertSame($full->limits, $full->without('roar')->limits);
        self::assertSame($full->policy, $full->with($roar)->policy);

        $open = new PlayPolicy('gm', everyone: true);
        $opened = $full->withPolicy($open);
        self::assertSame($open, $opened->policy);
        self::assertSame([$roar, $door], $opened->effects());
        self::assertSame($full->limits, $opened->limits);
    }

    public function testASoundOverTheLimitsOfTheBoardIsRefused(): void
    {
        $board = new Board(new PlayPolicy('gm'), new EffectLimits(100, 100));

        $this->expectExceptionObject(InvalidSound::because('The sound "roar" lasts 101 milliseconds, more than the 100 allowed.'));

        $board->with(new Effect('roar', 'Roar', 'roar.ogg', 101, 1));
    }

    public function testChangesKeepTheLimitsOfTheBoard(): void
    {
        $board = new Board(new PlayPolicy('gm'), new EffectLimits(100, 100), [new Effect('a', 'A', 'a', 100, 100)]);

        $this->expectException(InvalidSound::class);

        $board->without('a')->withPolicy(new PlayPolicy('gm2'))->with(new Effect('b', 'B', 'b', 101, 1));
    }

    public function testTwoSoundsOfTheSameKeyAreRefused(): void
    {
        $this->expectExceptionObject(InvalidSound::because('A board holds the sound "roar" once.'));

        new Board(new PlayPolicy('gm'), effects: [new Effect('roar', 'A', 'a', 1, 1), new Effect('roar', 'B', 'b', 1, 1)]);
    }

    public function testABoardHoldsAtMostAHundredSounds(): void
    {
        $effects = [];
        for ($index = 1; $index <= 100; ++$index) {
            $effects[] = new Effect('s'.$index, 'S', 's', 1, 1);
        }
        $board = new Board(new PlayPolicy('gm'), effects: $effects);
        self::assertCount(100, $board->effects());

        $this->expectExceptionObject(InvalidSound::because('A board holds at most 100 sounds, not 101.'));

        $board->with(new Effect('s101', 'S', 's', 1, 1));
    }
}

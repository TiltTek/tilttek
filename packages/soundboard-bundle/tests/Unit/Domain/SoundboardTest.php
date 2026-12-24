<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Domain;

use Closure;
use Phil\Ddd\Exception\DomainError;
use Phil\Ddd\Exception\InvalidValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\PlayPolicy;
use Tilttek\Soundboard\Track;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;
use Tilttek\SoundboardBundle\Domain\Soundboard;

#[CoversClass(Soundboard::class)]
#[CoversClass(RemoteRefused::class)]
#[CoversClass(UnknownSound::class)]
final class SoundboardTest extends TestCase
{
    public function testTheGameMasterAndThePlayersTheBoardLetsPlay(): void
    {
        $soundboard = $this->soundboard();

        self::assertTrue($soundboard->isGameMaster('gm'));
        self::assertFalse($soundboard->isGameMaster('ana'));
        self::assertTrue($soundboard->hasRemote('gm'));
        self::assertTrue($soundboard->hasRemote('ana'));
        self::assertFalse($soundboard->hasRemote('bo'));
    }

    public function testAShortSoundForThoseTheBoardLetsPlay(): void
    {
        $soundboard = $this->soundboard();

        self::assertSame('door', $soundboard->effect('door', 'gm')->key);
        self::assertSame('roar', $soundboard->effect('roar', 'ana')->key);

        try {
            $soundboard->effect('roar', 'bo');
            self::fail('A player the board does not let play played.');
        } catch (RemoteRefused $remoteRefused) {
            self::assertInstanceOf(DomainError::class, $remoteRefused);
            self::assertSame('The board does not let "bo" play "roar".', $remoteRefused->getMessage());
        }

        $this->expectException(UnknownSound::class);
        $this->expectExceptionMessageIs('The soundboard holds no sound "growl".');
        $soundboard->effect('growl', 'ana');
    }

    public function testTheAmbiencesAndTheMusicAreTheGameMasters(): void
    {
        $soundboard = $this->soundboard();

        self::assertSame('Forest', $soundboard->ambience('forest', 'gm')->name);
        self::assertSame('Tavern', $soundboard->playlist('tavern', 'gm')->name);
        self::assertSame('Ballad', $soundboard->track('tavern', 1, 'gm')->name);
        self::assertSame(['forest'], array_keys($soundboard->ambiences));
        self::assertSame(['tavern'], array_keys($soundboard->playlists));
        $soundboard->assertGameMaster('gm');

        foreach ([
            static fn (): Ambience => $soundboard->ambience('forest', 'ana'),
            static fn (): Playlist => $soundboard->playlist('tavern', 'ana'),
            static fn (): Track => $soundboard->track('tavern', 0, 'ana'),
            static fn () => $soundboard->assertGameMaster('ana'),
        ] as $press) {
            try {
                $press();
                self::fail('A player started what only the game master starts.');
            } catch (RemoteRefused $remoteRefused) {
                self::assertSame('Only the game master starts and stops the music and the ambiences, not "ana".', $remoteRefused->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{Closure(Soundboard): mixed, string}>
     */
    public static function unknown(): iterable
    {
        yield 'ambience' => [static fn (Soundboard $soundboard): Ambience => $soundboard->ambience('cave', 'gm'), 'The soundboard holds no ambience "cave".'];
        yield 'playlist' => [static fn (Soundboard $soundboard): Playlist => $soundboard->playlist('ball', 'gm'), 'The soundboard holds no playlist "ball".'];
        yield 'track' => [static fn (Soundboard $soundboard): Track => $soundboard->track('tavern', 2, 'gm'), 'The soundboard holds no track "tavern#2".'];
        yield 'track of no playlist' => [static fn (Soundboard $soundboard): Track => $soundboard->track('ball', 0, 'gm'), 'The soundboard holds no playlist "ball".'];
    }

    /**
     * @param Closure(Soundboard): mixed $press
     */
    #[DataProvider('unknown')]
    public function testWhatTheSoundboardDoesNotHold(Closure $press, string $message): void
    {
        $this->expectException(UnknownSound::class);
        $this->expectExceptionMessageIs($message);

        $press($this->soundboard());
    }

    public function testTheTableWithoutASoundboard(): void
    {
        self::assertSame('The table "table:9" has no soundboard.', UnknownSound::table('table:9')->getMessage());
        self::assertSame('The table does not let the current viewer listen.', RemoteRefused::notAtTable()->getMessage());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function keys(): iterable
    {
        yield 'empty' => [''];
        yield 'upper case' => ['Forest'];
        yield 'leading hyphen' => ['-forest'];
        yield 'trailing hyphen' => ['forest-'];
        yield 'space' => ['dark forest'];
        yield 'too long' => [str_repeat('a', 65)];
        yield 'new line' => ["forest\n"];
    }

    #[DataProvider('keys')]
    public function testAKeyOutOfItsShape(string $key): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessageIs(\sprintf('The keys of the ambiences are 1 to 64 lowercase letters, digits and inner hyphens, not %s.', json_encode(\strlen($key) > 40 ? substr($key, 0, 40).'…' : $key, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE)));

        new Soundboard($this->board(), [$key => new Ambience('Forest', 'forest.ogg')]);
    }

    public function testTheKeysWithinTheirShape(): void
    {
        $long = str_repeat('a', 64);
        $soundboard = new Soundboard($this->board(), ['a' => new Ambience('A', 'a.ogg'), 'dark-forest-2' => new Ambience('B', 'b.ogg'), $long => new Ambience('C', 'c.ogg'), 7 => new Ambience('D', 'd.ogg')], ['p' => new Playlist('P', PlaybackMode::Sequential)]);

        self::assertSame(['a', 'dark-forest-2', $long, '7'], array_map(strval(...), array_keys($soundboard->ambiences)));
        self::assertSame('D', $soundboard->ambience('7', 'gm')->name);

        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessageIs('The keys of the playlists are 1 to 64 lowercase letters, digits and inner hyphens, not "P".');
        new Soundboard($this->board(), [], ['P' => new Playlist('P', PlaybackMode::Sequential)]);
    }

    public function testFiftyAmbiencesAndFiftyPlaylistsAtMost(): void
    {
        $ambiences = [];
        $playlists = [];
        for ($i = 1; $i <= Soundboard::MAX_AMBIENCES; ++$i) {
            $ambiences['a'.$i] = new Ambience('A', 'a.ogg');
            $playlists['p'.$i] = new Playlist('P', PlaybackMode::Sequential);
        }

        self::assertCount(50, new Soundboard($this->board(), $ambiences, $playlists)->ambiences);

        try {
            new Soundboard($this->board(), $ambiences + ['a51' => new Ambience('A', 'a.ogg')]);
            self::fail('A soundboard held 51 ambiences.');
        } catch (InvalidValue $invalidValue) {
            self::assertSame('A soundboard holds at most 50 ambiences, not 51.', $invalidValue->getMessage());
        }

        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessageIs('A soundboard holds at most 50 playlists, not 51.');
        new Soundboard($this->board(), [], $playlists + ['p51' => new Playlist('P', PlaybackMode::Sequential)]);
    }

    private function soundboard(): Soundboard
    {
        return new Soundboard(
            $this->board(),
            ['forest' => new Ambience('Forest', 'forest.ogg')],
            ['tavern' => new Playlist('Tavern', PlaybackMode::Sequential, [new Track('Jig', 'jig.ogg'), new Track('Ballad', 'ballad.ogg')])],
        );
    }

    private function board(): Board
    {
        return new Board(new PlayPolicy('gm', ['ana']), effects: [
            new Effect('door', 'Door', 'door.ogg', 900, 30_000),
            new Effect('roar', 'Roar', 'roar.ogg', 3_000, 200_000),
        ]);
    }
}

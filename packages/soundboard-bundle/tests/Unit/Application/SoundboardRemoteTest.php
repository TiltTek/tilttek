<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Application;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\RemoteOrder;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingPublisher;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Seats;

#[CoversClass(SoundboardRemote::class)]
#[CoversClass(Seat::class)]
final class SoundboardRemoteTest extends TestCase
{
    private Seats $seats;

    private RecordingPublisher $publisher;

    private SoundboardRemote $remote;

    protected function setUp(): void
    {
        $this->seats = new Seats([Boards::TABLE => Boards::GAME_MASTER, 'table:9' => Boards::GAME_MASTER]);
        $this->publisher = new RecordingPublisher();
        $this->remote = new SoundboardRemote(new ConfiguredSoundboards([Boards::TABLE => Boards::table()]), $this->seats, $this->publisher, new PathSourceUrls(), new Randomizer(new Mt19937(3)));
    }

    public function testTheSeatOfTheCurrentViewer(): void
    {
        $seat = $this->remote->seat($this->table());
        self::assertInstanceOf(Seat::class, $seat);
        self::assertSame(Boards::TABLE, $seat->table->toString());
        self::assertSame(Boards::GAME_MASTER, $seat->listener);
        self::assertTrue($seat->isGameMaster());
        self::assertTrue($seat->hasRemote());
        self::assertSame(['forest'], array_keys($seat->soundboard->ambiences));

        $this->seats->listeners[Boards::TABLE] = Boards::PLAYER;
        $player = $this->remote->requireSeat($this->table());
        self::assertFalse($player->isGameMaster());
        self::assertTrue($player->hasRemote());

        $this->seats->listeners[Boards::TABLE] = Boards::LISTENER;
        self::assertFalse($this->remote->requireSeat($this->table())->hasRemote());

        self::assertNull($this->remote->seat(ResourceReference::fromString('table:8')));
        self::assertNull($this->remote->seat(ResourceReference::fromString('table:9')));
    }

    public function testAViewerTheTableDoesNotSeat(): void
    {
        $this->expectException(RemoteRefused::class);
        $this->expectExceptionMessageIs('The table does not let the current viewer listen.');

        $this->remote->requireSeat(ResourceReference::fromString('table:8'));
    }

    public function testATableWithoutASoundboard(): void
    {
        $this->expectException(UnknownSound::class);
        $this->expectExceptionMessageIs('The table "table:9" has no soundboard.');

        $this->remote->requireSeat(ResourceReference::fromString('table:9'));
    }

    public function testEachPressIsPushedToTheTable(): void
    {
        $effect = $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'effect', 'key' => 'whisper']));
        $ambience = $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'ambience', 'key' => 'forest']));
        $playlist = $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'playlist', 'key' => 'tavern']));
        $track = $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'track', 'key' => 'battle', 'track' => '0']));
        $stop = $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'stop', 'channel' => 'music']));

        self::assertSame([[Boards::TABLE, $effect], [Boards::TABLE, $ambience], [Boards::TABLE, $playlist], [Boards::TABLE, $track], [Boards::TABLE, $stop]], $this->publisher->cues);
        self::assertSame(['action' => 'effect', 'channel' => 'effects', 'key' => 'whisper', 'name' => null, 'emoji' => null, 'sound' => ['url' => '/media/whisper.ogg', 'volume' => 100]], $effect->toArray());
        self::assertSame(['url' => '/sounds/loops/forest.ogg', 'volume' => 60], $ambience->toArray()['loop']);
        self::assertSame([[['name' => 'Jig', 'url' => 'https://cdn.example/jig.ogg', 'volume' => 70, 'fade_in' => 1_000, 'fade_out' => 2_000]], [['name' => null, 'url' => '/sounds/music/ballad.ogg', 'volume' => 70, 'fade_in' => 0, 'fade_out' => 0]]], $playlist->toArray()['steps']);
        self::assertSame(['action' => 'track', 'channel' => 'music', 'key' => 'battle', 'index' => 0, 'steps' => [[['name' => 'Drums', 'url' => '/sounds/music/drums.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 500]]]], $track->toArray());
        self::assertSame(['action' => 'stop', 'channel' => 'music', 'key' => ''], $stop->toArray());
    }

    public function testAPlayerPlaysTheShortSoundsOnly(): void
    {
        $this->seats->listeners[Boards::TABLE] = Boards::PLAYER;
        $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'effect', 'key' => 'roar']));
        self::assertCount(1, $this->publisher->cues);

        foreach ([['action' => 'ambience', 'key' => 'forest'], ['action' => 'playlist', 'key' => 'tavern'], ['action' => 'track', 'key' => 'battle', 'track' => '0'], ['action' => 'stop']] as $fields) {
            try {
                $this->remote->press($this->table(), RemoteOrder::fromForm($fields));
                self::fail('A player pressed a button of the game master.');
            } catch (RemoteRefused $remoteRefused) {
                self::assertSame('Only the game master starts and stops the music and the ambiences, not "member:2".', $remoteRefused->getMessage());
            }
        }

        $this->seats->listeners[Boards::TABLE] = Boards::LISTENER;

        try {
            $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'effect', 'key' => 'roar']));
            self::fail('A listener the board does not let play played.');
        } catch (RemoteRefused $remoteRefused) {
            self::assertSame('The board does not let "member:3" play "roar".', $remoteRefused->getMessage());
        }

        self::assertCount(1, $this->publisher->cues);
    }

    public function testNothingIsPushedForWhatTheSoundboardDoesNotHold(): void
    {
        try {
            $this->remote->press($this->table(), RemoteOrder::fromForm(['action' => 'effect', 'key' => 'growl']));
            self::fail('A sound the board does not hold was played.');
        } catch (UnknownSound $unknownSound) {
            self::assertSame('The soundboard holds no sound "growl".', $unknownSound->getMessage());
        }

        $this->expectException(RemoteRefused::class);

        try {
            $this->remote->press(ResourceReference::fromString('table:8'), RemoteOrder::fromForm(['action' => 'stop']));
        } finally {
            self::assertSame([], $this->publisher->cues);
        }
    }

    private function table(): ResourceReference
    {
        return ResourceReference::fromString(Boards::TABLE);
    }
}

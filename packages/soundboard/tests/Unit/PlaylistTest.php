<?php

declare(strict_types=1);

namespace Tilttek\Soundboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Soundboard\Channel;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Mixer;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\Track;
use Tilttek\Soundboard\Volume;

#[CoversClass(Playlist::class)]
#[CoversClass(Mixer::class)]
final class PlaylistTest extends TestCase
{
    public function testEachModeGivesItsPass(): void
    {
        $a = new Track('A', 'a');
        $b = new Track('B', 'b');
        $c = new Track('C', 'c');
        $tracks = [$a, $b, $c];

        $sequential = new Playlist('Travel', PlaybackMode::Sequential, $tracks);
        self::assertSame('Travel', $sequential->name);
        self::assertSame(PlaybackMode::Sequential, $sequential->mode);
        self::assertSame($tracks, $sequential->tracks);
        self::assertSame([[$a], [$b], [$c]], $sequential->pass());
        self::assertSame([[$a, $b, $c]], new Playlist('Storm', PlaybackMode::Simultaneous, $tracks)->pass());
        self::assertSame([], new Playlist('Board', PlaybackMode::OnDemand, $tracks)->pass());
        self::assertSame([], new Playlist('Empty', PlaybackMode::Simultaneous)->pass());

        $shuffled = new Playlist('Tavern', PlaybackMode::Shuffle, $tracks)->pass(new Randomizer(new Mt19937(3)));
        $expected = array_map(static fn (Track $track): array => [$track], new Randomizer(new Mt19937(3))->shuffleArray($tracks));
        self::assertSame($expected, $shuffled);
        self::assertNotSame([[$a], [$b], [$c]], $shuffled);
    }

    public function testAPlaylistHoldsAtMostTwoHundredTracks(): void
    {
        self::assertCount(200, new Playlist('P', PlaybackMode::Sequential, array_fill(0, 200, new Track('T', 't')))->tracks);

        $this->expectExceptionObject(InvalidSound::because('A playlist has at most 200 tracks, not 201.'));

        new Playlist('P', PlaybackMode::Sequential, array_fill(0, 201, new Track('T', 't')));
    }

    public function testAPlaylistWithoutNameIsRefused(): void
    {
        $this->expectExceptionObject(InvalidSound::because('The name of a playlist is 1 to 80 characters on one line, not "".'));

        new Playlist('', PlaybackMode::Sequential);
    }

    public function testTheMixerHearsASoundThroughItsChannelThenTheMaster(): void
    {
        $mixer = new Mixer();
        foreach (Channel::cases() as $channel) {
            self::assertSame(100, $mixer->channel($channel)->percent);
        }

        $mixer = $mixer->withChannel(Channel::Music, new Volume(50))->withMaster(new Volume(80));
        self::assertSame(80, $mixer->master->percent);
        self::assertSame(50, $mixer->music->percent);
        self::assertSame(100, $mixer->ambience->percent);
        self::assertSame(100, $mixer->effects->percent);
        self::assertSame(36, $mixer->level(Channel::Music, new Volume(90))->percent);
        self::assertSame(72, $mixer->level(Channel::Effects, new Volume(90))->percent);

        $mixer = $mixer->withChannel(Channel::Ambience, new Volume(40))->withChannel(Channel::Effects, new Volume(30));
        self::assertSame(50, $mixer->channel(Channel::Music)->percent);
        self::assertSame(40, $mixer->channel(Channel::Ambience)->percent);
        self::assertSame(30, $mixer->channel(Channel::Effects)->percent);
        self::assertSame(80, $mixer->master->percent);
    }
}

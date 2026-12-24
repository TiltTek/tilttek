<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Channel;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\Track;
use Tilttek\Soundboard\Volume;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\PlayerCue;
use Tilttek\SoundboardBundle\Application\RemoteAction;

#[CoversClass(PlayerCue::class)]
final class PlayerCueTest extends TestCase
{
    public function testAShortSoundWithoutTheNameOfAHiddenOne(): void
    {
        $urls = new PathSourceUrls();
        $cue = PlayerCue::effect('roar', new Effect('roar', 'Dragon roars', 'roar.ogg', 3_000, 200_000, new Volume(80), '🐉'), $urls);

        self::assertSame(RemoteAction::Effect, $cue->action);
        self::assertSame(Channel::Effects, $cue->channel);
        self::assertSame('roar', $cue->key);
        self::assertSame(['action' => 'effect', 'channel' => 'effects', 'key' => 'roar', 'name' => 'Dragon roars', 'emoji' => '🐉', 'sound' => ['url' => '/sounds/roar.ogg', 'volume' => 80]], $cue->toArray());

        $hidden = PlayerCue::effect('whisper', new Effect('whisper', 'The traitor whispers', 'whisper.ogg', 1_000, 9_000, emoji: '🦊', hidden: true), $urls);
        self::assertSame(['action' => 'effect', 'channel' => 'effects', 'key' => 'whisper', 'name' => null, 'emoji' => null, 'sound' => ['url' => '/sounds/whisper.ogg', 'volume' => 100]], $hidden->toArray());
        self::assertStringNotContainsString('traitor', json_encode($hidden->toArray(), \JSON_THROW_ON_ERROR));
    }

    public function testAnAmbienceAndItsLayers(): void
    {
        $cue = PlayerCue::ambience('forest', new Ambience('Forest', 'forest.ogg', [new Layer('crow.ogg', 20, 90, new Volume(40)), new Layer('/owl.ogg', 30, 30)], new Volume(60)), new PathSourceUrls());

        self::assertSame(Channel::Ambience, $cue->channel);
        self::assertSame([
            'action' => 'ambience',
            'channel' => 'ambience',
            'key' => 'forest',
            'name' => 'Forest',
            'loop' => ['url' => '/sounds/forest.ogg', 'volume' => 60],
            'layers' => [
                ['url' => '/sounds/crow.ogg', 'volume' => 40, 'min_gap' => 20, 'max_gap' => 90],
                ['url' => '/owl.ogg', 'volume' => 100, 'min_gap' => 30, 'max_gap' => 30],
            ],
        ], $cue->toArray());
    }

    public function testAPlaylistInStepsDrawnOnceForEveryone(): void
    {
        $tracks = [new Track('Jig', 'jig.ogg', new Volume(70), 1_000, 2_000), new Track('Ballad', 'ballad.ogg', hidden: true), new Track('Reel', 'reel.ogg')];
        $urls = new PathSourceUrls('/audio');
        $jig = ['name' => 'Jig', 'url' => '/audio/jig.ogg', 'volume' => 70, 'fade_in' => 1_000, 'fade_out' => 2_000];
        $ballad = ['name' => null, 'url' => '/audio/ballad.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 0];
        $reel = ['name' => 'Reel', 'url' => '/audio/reel.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 0];

        $sequential = PlayerCue::playlist('tavern', new Playlist('Tavern', PlaybackMode::Sequential, $tracks), $urls, new Randomizer());
        self::assertSame(Channel::Music, $sequential->channel);
        self::assertSame(['action' => 'playlist', 'channel' => 'music', 'key' => 'tavern', 'name' => 'Tavern', 'mode' => 'sequential', 'steps' => [[$jig], [$ballad], [$reel]]], $sequential->toArray());

        $together = PlayerCue::playlist('storm', new Playlist('Storm', PlaybackMode::Simultaneous, $tracks), $urls, new Randomizer());
        self::assertSame([[$jig, $ballad, $reel]], $together->toArray()['steps']);

        $onDemand = PlayerCue::playlist('battle', new Playlist('Battle', PlaybackMode::OnDemand, $tracks), $urls, new Randomizer());
        self::assertSame([], $onDemand->toArray()['steps']);

        $shuffled = PlayerCue::playlist('tavern', new Playlist('Tavern', PlaybackMode::Shuffle, $tracks), $urls, new Randomizer(new Mt19937(7)));
        $expected = array_map(
            static fn (Track $track): array => [['name' => $track->nameShownTo(false), 'url' => '/audio/'.$track->source, 'volume' => $track->volume->percent, 'fade_in' => $track->fadeIn, 'fade_out' => $track->fadeOut]],
            new Randomizer(new Mt19937(7))->shuffleArray($tracks),
        );
        self::assertSame($expected, $shuffled->toArray()['steps']);
    }

    public function testATrackStartedByHand(): void
    {
        $cue = PlayerCue::track('battle', 2, new Track('Drums', 'drums.ogg', fadeOut: 500), new PathSourceUrls());

        self::assertSame(RemoteAction::Track, $cue->action);
        self::assertSame(['action' => 'track', 'channel' => 'music', 'key' => 'battle', 'index' => 2, 'steps' => [[['name' => 'Drums', 'url' => '/sounds/drums.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 500]]]], $cue->toArray());
    }

    public function testSilence(): void
    {
        self::assertSame(['action' => 'stop', 'channel' => 'music', 'key' => ''], PlayerCue::stop(Channel::Music)->toArray());
        self::assertSame(['action' => 'stop', 'channel' => null, 'key' => ''], PlayerCue::stop(null)->toArray());
        self::assertNull(PlayerCue::stop(null)->channel);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Random\Randomizer;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Channel;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\Track;
use Tilttek\SoundboardBundle\Application\Contract\SourceUrls;

/**
 * What the players of a table receive when the remote control is pressed, as its player in the browser reads it.
 *
 * Every listener receives the same cue, so it carries what a player may see: a hidden sound comes without its name or
 * emoji, a hidden track without its name. Each source is already the address the browser plays it from; the volumes are
 * whole percents, the fades and the gaps between the plays of a layer are in milliseconds and seconds, as in the
 * library. The order of a shuffled playlist is drawn here, once, so that every player hears the same.
 */
final readonly class PlayerCue
{
    /**
     * @param array<string, mixed> $payload
     */
    private function __construct(
        public RemoteAction $action,
        public ?Channel $channel,
        public string $key,
        private array $payload,
    ) {
    }

    public static function effect(string $key, Effect $effect, SourceUrls $urls): self
    {
        return new self(RemoteAction::Effect, Channel::Effects, $key, [
            'name' => $effect->nameShownTo(false),
            'emoji' => $effect->hidden ? null : $effect->emoji,
            'sound' => ['url' => $urls->url($effect->source), 'volume' => $effect->volume->percent],
        ]);
    }

    public static function ambience(string $key, Ambience $ambience, SourceUrls $urls): self
    {
        return new self(RemoteAction::Ambience, Channel::Ambience, $key, [
            'name' => $ambience->name,
            'loop' => ['url' => $urls->url($ambience->loop), 'volume' => $ambience->loopVolume->percent],
            'layers' => array_map(static fn (Layer $layer): array => [
                'url' => $urls->url($layer->source),
                'volume' => $layer->volume->percent,
                'min_gap' => $layer->minGap,
                'max_gap' => $layer->maxGap,
            ], $ambience->layers),
        ]);
    }

    /**
     * A playlist started from its beginning: its steps are the tracks that start together, none for a playlist played
     * on demand, whose tracks the game master starts one by one.
     */
    public static function playlist(string $key, Playlist $playlist, SourceUrls $urls, Randomizer $randomizer): self
    {
        return new self(RemoteAction::Playlist, Channel::Music, $key, [
            'name' => $playlist->name,
            'mode' => $playlist->mode->value,
            'steps' => array_map(
                static fn (array $step): array => array_map(static fn (Track $track): array => self::trackView($track, $urls), $step),
                $playlist->pass($randomizer),
            ),
        ]);
    }

    public static function track(string $key, int $index, Track $track, SourceUrls $urls): self
    {
        return new self(RemoteAction::Track, Channel::Music, $key, [
            'index' => $index,
            'steps' => [[self::trackView($track, $urls)]],
        ]);
    }

    /**
     * Silence, faded out, on one channel, or on all of them when null.
     */
    public static function stop(?Channel $channel): self
    {
        return new self(RemoteAction::Stop, $channel, '', []);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['action' => $this->action->value, 'channel' => $this->channel?->value, 'key' => $this->key] + $this->payload;
    }

    /**
     * @return array{name: ?string, url: string, volume: int, fade_in: int, fade_out: int}
     */
    private static function trackView(Track $track, SourceUrls $urls): array
    {
        return [
            'name' => $track->nameShownTo(false),
            'url' => $urls->url($track->source),
            'volume' => $track->volume->percent,
            'fade_in' => $track->fadeIn,
            'fade_out' => $track->fadeOut,
        ];
    }
}

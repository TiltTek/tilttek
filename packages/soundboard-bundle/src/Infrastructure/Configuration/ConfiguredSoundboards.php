<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Configuration;

use Override;
use Phil\Ddd\Exception\InvalidValue;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\EffectLimits;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\PlayPolicy;
use Tilttek\Soundboard\Track;
use Tilttek\Soundboard\Volume;
use Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository;
use Tilttek\SoundboardBundle\Domain\Soundboard;

/**
 * The soundboards of the `tables` of the bundle's configuration, built once, when the service is.
 *
 * @phpstan-type EffectConfig array{name: string, source: string, milliseconds: int, bytes: int, volume: int, emoji: ?string, hidden: bool}
 * @phpstan-type LayerConfig array{source: string, min_gap: int, max_gap: int, volume: int}
 * @phpstan-type AmbienceConfig array{name: string, loop: string, volume: int, layers: list<LayerConfig>}
 * @phpstan-type TrackConfig array{name: string, source: string, volume: int, fade_in: int, fade_out: int, hidden: bool}
 * @phpstan-type PlaylistConfig array{name: string, mode: string, tracks: list<TrackConfig>}
 * @phpstan-type TableConfig array{game_master: string, players: list<string>, everyone: bool, limits: array{milliseconds: int, bytes: int}, effects: array<array-key, EffectConfig>, ambiences: array<string, AmbienceConfig>, playlists: array<string, PlaylistConfig>}
 */
final readonly class ConfiguredSoundboards implements SoundboardRepository
{
    /** @var array<array-key, Soundboard> */
    private array $soundboards;

    /**
     * @param array<array-key, TableConfig> $tables by the reference of the table
     *
     * @throws InvalidSound when a sound, an ambience or a playlist is out of its shape or its bounds
     * @throws InvalidValue when a key is out of its shape, or a soundboard holds too many ambiences or playlists
     */
    public function __construct(array $tables = [])
    {
        $soundboards = [];
        foreach ($tables as $table => $config) {
            $soundboards[$table] = $this->soundboard($config);
        }
        $this->soundboards = $soundboards;
    }

    #[Override]
    public function forTable(string $table): ?Soundboard
    {
        return $this->soundboards[$table] ?? null;
    }

    /**
     * @param TableConfig $config
     */
    private function soundboard(array $config): Soundboard
    {
        $effects = [];
        foreach ($config['effects'] as $key => $effect) {
            $effects[] = new Effect((string) $key, $effect['name'], $effect['source'], $effect['milliseconds'], $effect['bytes'], new Volume($effect['volume']), $effect['emoji'], $effect['hidden']);
        }

        return new Soundboard(
            new Board(
                new PlayPolicy($config['game_master'], $config['players'], $config['everyone']),
                new EffectLimits($config['limits']['milliseconds'], $config['limits']['bytes']),
                $effects,
            ),
            array_map(static fn (array $ambience): Ambience => new Ambience(
                $ambience['name'],
                $ambience['loop'],
                array_map(static fn (array $layer): Layer => new Layer($layer['source'], $layer['min_gap'], $layer['max_gap'], new Volume($layer['volume'])), $ambience['layers']),
                new Volume($ambience['volume']),
            ), $config['ambiences']),
            array_map(static fn (array $playlist): Playlist => new Playlist(
                $playlist['name'],
                PlaybackMode::from($playlist['mode']),
                array_map(static fn (array $track): Track => new Track($track['name'], $track['source'], new Volume($track['volume']), $track['fade_in'], $track['fade_out'], $track['hidden']), $playlist['tracks']),
            ), $config['playlists']),
        );
    }
}

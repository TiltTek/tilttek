<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Domain;

use Phil\Ddd\Exception\InvalidValue;
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\Playlist;
use Tilttek\Soundboard\Track;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;

/**
 * Everything a table can hear: the board of short sounds and who plays them, and the ambiences and playlists of the
 * game master, each under a key the remote control names it by.
 *
 * The game master is the board's: they start and stop the ambiences and the music; a player plays the short sounds
 * the board lets them play, and nothing else.
 */
final readonly class Soundboard
{
    /** As many scenes as a long campaign prepares, few enough that the remote control stays one page. */
    public const int MAX_AMBIENCES = 50;

    public const int MAX_PLAYLISTS = 50;

    /** @var array<string, Ambience> */
    public array $ambiences;

    /** @var array<string, Playlist> */
    public array $playlists;

    /**
     * @param array<array-key, Ambience> $ambiences by key
     * @param array<array-key, Playlist> $playlists by key
     *
     * @throws InvalidValue when a key is not 1 to 64 lowercase letters, digits and inner hyphens, or there are more
     *                      than 50 ambiences or 50 playlists
     */
    public function __construct(public Board $board, array $ambiences = [], array $playlists = [])
    {
        $this->ambiences = $this->keyed($ambiences, 'ambiences', self::MAX_AMBIENCES);
        $this->playlists = $this->keyed($playlists, 'playlists', self::MAX_PLAYLISTS);
    }

    public function isGameMaster(string $player): bool
    {
        return $player === $this->board->policy->gameMaster;
    }

    /**
     * Whether the player may use the remote control at all: the game master, or a player the board lets play.
     */
    public function hasRemote(string $player): bool
    {
        return $this->board->policy->allows($player);
    }

    /**
     * @throws RemoteRefused when the board does not let the player play
     * @throws UnknownSound  when the board holds no sound of that key
     */
    public function effect(string $key, string $player): Effect
    {
        if (!$this->board->policy->allows($player)) {
            throw RemoteRefused::effect($player, $key);
        }

        foreach ($this->board->effects() as $effect) {
            if ($effect->key === $key) {
                return $effect;
            }
        }

        throw UnknownSound::named('sound', $key);
    }

    /**
     * @throws RemoteRefused when the player is not the game master
     * @throws UnknownSound  when there is no ambience of that key
     */
    public function ambience(string $key, string $player): Ambience
    {
        $this->assertGameMaster($player);

        return $this->ambiences[$key] ?? throw UnknownSound::named('ambience', $key);
    }

    /**
     * @throws RemoteRefused when the player is not the game master
     * @throws UnknownSound  when there is no playlist of that key
     */
    public function playlist(string $key, string $player): Playlist
    {
        $this->assertGameMaster($player);

        return $this->playlists[$key] ?? throw UnknownSound::named('playlist', $key);
    }

    /**
     * A track of a playlist, counted from 0: what the game master starts by hand in a playlist played on demand.
     *
     * @throws RemoteRefused when the player is not the game master
     * @throws UnknownSound  when there is no such playlist or track
     */
    public function track(string $playlist, int $index, string $player): Track
    {
        return $this->playlist($playlist, $player)->tracks[$index] ?? throw UnknownSound::named('track', $playlist.'#'.$index);
    }

    /**
     * @throws RemoteRefused when the player is not the game master
     */
    public function assertGameMaster(string $player): void
    {
        if (!$this->isGameMaster($player)) {
            throw RemoteRefused::gameMasterOnly($player);
        }
    }

    /**
     * @template T of object
     *
     * @param array<array-key, T> $values
     *
     * @return array<string, T>
     */
    private function keyed(array $values, string $what, int $max): array
    {
        if (\count($values) > $max) {
            throw InvalidValue::because(\sprintf('A soundboard holds at most %d %s, not %d.', $max, $what, \count($values)));
        }

        $keyed = [];
        foreach ($values as $key => $value) {
            $key = (string) $key;
            if (1 !== preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?\z/', $key)) {
                throw InvalidValue::because(\sprintf('The keys of the %s are 1 to 64 lowercase letters, digits and inner hyphens, not %s.', $what, InvalidSound::quote($key)));
            }
            $keyed[$key] = $value;
        }

        return $keyed;
    }
}

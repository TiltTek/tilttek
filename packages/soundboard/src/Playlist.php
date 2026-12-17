<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Random\Randomizer;
use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * Up to 200 tracks and the way they play.
 */
final readonly class Playlist
{
    public const int MAX_TRACKS = 200;

    public string $name;

    /** @var list<Track> */
    public array $tracks;

    /**
     * @param iterable<Track> $tracks
     *
     * @throws InvalidSound when the name is out of its shape or there are more than 200 tracks
     */
    public function __construct(string $name, public PlaybackMode $mode, iterable $tracks = [])
    {
        $this->name = Text::line($name, 'The name of a playlist', Effect::MAX_NAME);
        $list = [];
        foreach ($tracks as $track) {
            $list[] = $track;
        }
        if (\count($list) > self::MAX_TRACKS) {
            throw InvalidSound::because(\sprintf('A playlist has at most %d tracks, not %d.', self::MAX_TRACKS, \count($list)));
        }
        $this->tracks = $list;
    }

    /**
     * One pass of the playlist: each step is the tracks that start together. Empty for a playlist played on demand.
     *
     * @return list<non-empty-list<Track>>
     */
    public function pass(Randomizer $randomizer = new Randomizer()): array
    {
        if ([] === $this->tracks) {
            return [];
        }

        return match ($this->mode) {
            PlaybackMode::Sequential => array_map(static fn (Track $track): array => [$track], $this->tracks),
            PlaybackMode::Shuffle => array_map(static fn (Track $track): array => [$track], $randomizer->shuffleArray($this->tracks)),
            PlaybackMode::Simultaneous => [$this->tracks],
            PlaybackMode::OnDemand => [],
        };
    }
}

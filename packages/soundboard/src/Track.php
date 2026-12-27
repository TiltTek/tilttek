<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A piece of a playlist, faded in and out so that a change of scene does not cut the music dead.
 */
final readonly class Track
{
    public const int MAX_FADE = 30_000;

    public string $name;

    public string $source;

    /**
     * @param bool          $hidden   whether the players see a placeholder instead of the name
     * @param Loudness|null $loudness null when nobody measured it: the track then plays at its own volume
     *
     * @throws InvalidSound when a text is out of its shape or a fade is not 0 to 30 000 milliseconds
     */
    public function __construct(
        string $name,
        string $source,
        public Volume $volume = new Volume(),
        public int $fadeIn = 0,
        public int $fadeOut = 0,
        public bool $hidden = false,
        public ?Loudness $loudness = null,
    ) {
        $this->name = Text::line($name, 'The name of a track', Effect::MAX_NAME);
        $this->source = Text::line($source, 'The source of a track', Effect::MAX_SOURCE);
        foreach ([$fadeIn, $fadeOut] as $fade) {
            if ($fade < 0 || $fade > self::MAX_FADE) {
                throw InvalidSound::because(\sprintf('A fade lasts 0 to %d milliseconds, not %d.', self::MAX_FADE, $fade));
            }
        }
    }

    /**
     * The track's own volume, brought down to a target its recording is louder than.
     */
    public function levelled(Loudness $target): Volume
    {
        return $this->loudness instanceof Loudness ? $this->volume->through($this->loudness->volumeFor($target)) : $this->volume;
    }

    /**
     * The name a viewer sees: the game master always sees it, the players see null for a hidden track.
     */
    public function nameShownTo(bool $gameMaster): ?string
    {
        return $gameMaster || !$this->hidden ? $this->name : null;
    }
}

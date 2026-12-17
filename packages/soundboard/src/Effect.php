<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A short sound of a board, played on demand: a door slams, a dragon roars.
 *
 * The source is the application's reference to the audio file, opaque to the library. Its duration and size are the
 * ones the application measured, checked against the limits of the board it joins.
 */
final readonly class Effect
{
    public const int MAX_NAME = 80;

    public const int MAX_SOURCE = 255;

    private const int MAX_EMOJI_BYTES = 32;

    public string $key;

    public string $name;

    public string $source;

    /**
     * @param bool $hidden whether the players see a placeholder instead of the name, so that a sound does not give away
     *                     what is coming
     *
     * @throws InvalidSound when a text, the duration, the size or the emoji is out of its shape
     */
    public function __construct(
        string $key,
        string $name,
        string $source,
        public int $milliseconds,
        public int $bytes,
        public Volume $volume = new Volume(),
        public ?string $emoji = null,
        public bool $hidden = false,
    ) {
        $this->key = Text::key($key, 'The key of a sound');
        $this->name = Text::line($name, 'The name of a sound', self::MAX_NAME);
        $this->source = Text::line($source, 'The source of a sound', self::MAX_SOURCE);
        if ($milliseconds < 1) {
            throw InvalidSound::because(\sprintf('A sound lasts at least 1 millisecond, not %d.', $milliseconds));
        }
        if ($bytes < 1) {
            throw InvalidSound::because(\sprintf('A sound weighs at least 1 byte, not %d.', $bytes));
        }
        if (null !== $emoji && (\strlen($emoji) > self::MAX_EMOJI_BYTES || 1 !== preg_match('/\A(?=\S)\X\z/u', $emoji))) {
            throw InvalidSound::because(\sprintf('The emoji of a sound is one visible character, not %s.', InvalidSound::quote($emoji)));
        }
    }

    /**
     * The name a viewer sees: the game master always sees it, the players see null for a hidden sound.
     */
    public function nameShownTo(bool $gameMaster): ?string
    {
        return $gameMaster || !$this->hidden ? $this->name : null;
    }
}

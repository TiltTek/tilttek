<?php

declare(strict_types=1);

namespace Tilttek\SessionPrep;

use Tilttek\SessionPrep\Exception\InvalidPreparation;
use Tilttek\SessionPrep\Internal\Identifier;
use Tilttek\SessionPrep\Internal\Text;

/**
 * A scene that might happen: a title, what the game master needs to run it, the non-player characters and places it
 * features, by their keys in the preparation, whether it was played or skipped, how long it should last, and whether
 * the session does without it.
 */
final readonly class Scene implements Part
{
    public const int MAX_TITLE = 200;

    public const int MAX_SUMMARY = 4_000;

    public const int MAX_CHARACTERS = 20;

    public const int MAX_PLACES = 10;

    public const int MAX_MINUTES = 1_440;

    public string $title;

    public string $summary;

    /** @var list<string> */
    public array $characters;

    /** @var list<string> */
    public array $places;

    /**
     * @param string       $title      one line, 1 to 200 characters
     * @param string       $summary    lines, at most 4000 characters
     * @param list<string> $characters the keys of the non-player characters it features, at most 20
     * @param list<string> $places     the keys of the places it happens in, at most 10
     * @param ?int         $minutes    how long it should last, 1 to 1440, or null when the game master does not say
     * @param bool         $optional   whether it may be cut when time runs short
     *
     * @throws InvalidPreparation when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $key,
        string $title,
        string $summary = '',
        array $characters = [],
        array $places = [],
        public SceneStatus $status = SceneStatus::Planned,
        public ?int $minutes = null,
        public bool $optional = false,
    ) {
        Identifier::key($key, 'a scene');
        $this->title = Text::line($title, self::MAX_TITLE, 'title of a scene');
        $this->summary = Text::block($summary, self::MAX_SUMMARY, 'summary of a scene');
        $this->characters = Identifier::keys($characters, self::MAX_CHARACTERS, "A scene's list of characters");
        $this->places = Identifier::keys($places, self::MAX_PLACES, "A scene's list of places");

        if (null !== $minutes && ($minutes < 1 || $minutes > self::MAX_MINUTES)) {
            throw InvalidPreparation::because(\sprintf('A scene lasts 1 to %d minutes.', self::MAX_MINUTES));
        }
    }

    public function withStatus(SceneStatus $status): self
    {
        return new self($this->key, $this->title, $this->summary, $this->characters, $this->places, $status, $this->minutes, $this->optional);
    }

    /**
     * The scene without the character of the key among those it features.
     */
    public function withoutCharacter(string $key): self
    {
        return new self($this->key, $this->title, $this->summary, array_values(array_diff($this->characters, [$key])), $this->places, $this->status, $this->minutes, $this->optional);
    }

    /**
     * The scene without the place of the key among those it happens in.
     */
    public function withoutPlace(string $key): self
    {
        return new self($this->key, $this->title, $this->summary, $this->characters, array_values(array_diff($this->places, [$key])), $this->status, $this->minutes, $this->optional);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameEngineBundle\Application;

/**
 * Who reads a table: a seat, with the preferences its player chose; the audience, which sees what the game shows a
 * null seat; or no one, refused. Reading the whole log of a finished table is a permission of its own: the log holds
 * every move as it was made — the text of a role-playing scene's notes, where the view shows their number —, so a
 * seat reads it unless the resolver says otherwise, and the audience only when the resolver says so.
 */
final readonly class Viewer
{
    /**
     * @param array<string, mixed> $preferences the values the player chose; the game's defaults for the others
     * @param bool                 $log         whether it reads the whole log of the table once its game is over
     */
    private function __construct(
        public bool $allowed,
        public ?string $seat = null,
        public array $preferences = [],
        public bool $log = false,
    ) {
    }

    /**
     * @param array<string, mixed> $preferences
     */
    public static function seat(string $seat, array $preferences = [], bool $log = true): self
    {
        return new self(true, $seat, $preferences, $log);
    }

    /**
     * @param array<string, mixed> $preferences
     */
    public static function audience(array $preferences = [], bool $log = false): self
    {
        return new self(true, null, $preferences, $log);
    }

    public static function denied(): self
    {
        return new self(false);
    }
}

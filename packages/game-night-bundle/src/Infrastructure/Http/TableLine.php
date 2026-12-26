<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

/**
 * A table of a night as the viewer reads it.
 *
 * @internal
 */
final readonly class TableLine
{
    /**
     * @param int          $number  its place among the tables of the night, from 1
     * @param ?string      $game    the identifier of its game
     * @param ?string      $title   the title of its game
     * @param ?string      $leader  the name of the member who leads it
     * @param list<string> $members the names of those who sit there; empty when the viewer may not read them
     * @param bool         $own     whether the viewer sits there
     * @param bool         $fits    whether the viewer, and their guest, have the places to sit there
     */
    public function __construct(
        public string $id,
        public int $number,
        public int $seats,
        public int $taken,
        public ?string $game,
        public ?string $title,
        public ?string $leader,
        public array $members,
        public bool $own,
        public bool $fits,
    ) {
    }
}

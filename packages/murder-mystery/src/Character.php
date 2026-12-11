<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;

/**
 * A role of the script: what every guest knows of it, and the booklet its player reads, one part per round, each opened
 * at the host's signal. A character has no gender of its own to cast by: each guest picks the role they want.
 */
final readonly class Character
{
    public const int MAX_NAME_BYTES = 200;

    public const int MAX_INTRODUCTION_BYTES = 2_000;

    public const int MAX_PART_BYTES = 20_000;

    /**
     * @param string       $introduction what every guest reads of the character, before the party
     * @param list<string> $booklet      what its player reads, one part per round from the first; an empty part when the
     *                                   round brings them nothing new
     * @param bool         $optional     whether the party may start without anyone playing it
     *
     * @throws InvalidMystery when a value is out of its shape, or the booklet has no part or more than the rounds a
     *                        mystery may have
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $introduction,
        public array $booklet,
        public bool $optional = false,
    ) {
        Guard::identifier($id, 'a character');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of a character');
        Guard::text($introduction, self::MAX_INTRODUCTION_BYTES, 'The introduction of a character', lines: true);
        Guard::range(\count($booklet), 1, Mystery::MAX_ROUNDS, 'The parts of a booklet');

        foreach ($booklet as $part) {
            if ('' !== $part) {
                Guard::text($part, self::MAX_PART_BYTES, 'A part of a booklet', lines: true);
            }
        }
    }
}

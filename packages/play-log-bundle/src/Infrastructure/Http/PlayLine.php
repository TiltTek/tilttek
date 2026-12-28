<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use DateTimeImmutable;
use Tilttek\PlayLog\Result;

/**
 * A play as the viewer reads it, with the titles and the names in place of the identifiers.
 *
 * @internal
 */
final readonly class PlayLine
{
    /** The readers of a play whose group the viewer does not play in: no identifier of a group has this shape. */
    public const string OTHER_GROUP = '*';

    /**
     * @param list<SeatLine> $seats
     * @param ?string        $group    the name of the group, when the viewer plays in it
     * @param string         $recorder the name of who logged it
     * @param bool           $own      whether the viewer logged it
     * @param bool           $declined whether the viewer declined their seat
     * @param string         $readers  the group that reads it: its identifier when the viewer plays in it, `OTHER_GROUP`
     *                                 when they do not, empty without a group
     */
    public function __construct(
        public string $id,
        public string $game,
        public Result $result,
        public ?DateTimeImmutable $playedAt,
        public ?int $minutes,
        public ?string $group,
        public ?string $place,
        public array $seats,
        public string $recorder,
        public bool $own,
        public bool $declined,
        public string $readers,
    ) {
    }

    /**
     * Whether a group the viewer does not play in reads the play; which one is not theirs to know.
     */
    public function isReadByOthers(): bool
    {
        return self::OTHER_GROUP === $this->readers;
    }

    /**
     * The seat of the viewer, when they hold one.
     */
    public function seat(): ?SeatLine
    {
        return array_find($this->seats, static fn (SeatLine $seat): bool => $seat->own);
    }
}

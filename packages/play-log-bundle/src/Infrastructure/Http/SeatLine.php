<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

/**
 * A seat as the viewer reads it.
 *
 * @internal
 */
final readonly class SeatLine
{
    /**
     * @param string $name    the name of the member, or the word for a guest or for a member without a name to show
     * @param bool   $own     whether it is the viewer's
     * @param bool   $waiting whether its member has not confirmed it
     */
    public function __construct(
        public string $name,
        public ?int $score,
        public bool $won,
        public bool $own,
        public bool $waiting,
    ) {
    }
}

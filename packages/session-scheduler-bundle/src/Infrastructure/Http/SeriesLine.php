<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use DateTimeImmutable;

/**
 * A series as the screens show it to a member.
 *
 * @internal
 */
final readonly class SeriesLine
{
    /**
     * @param list<string>       $players by name
     * @param string             $repeat  the key of what its rule says
     * @param ?DateTimeImmutable $until   the last day of the rule
     * @param bool               $runs    whether the viewer is its game master
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $gameMaster,
        public array $players,
        public DateTimeImmutable $startsAt,
        public string $repeat,
        public ?DateTimeImmutable $until,
        public int $minutes,
        public int $quorum,
        public int $notice,
        public ?int $reminder,
        public bool $runs,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Tilttek\GameNight\Vote\VoteOutcome;

/**
 * A whole night as the viewer reads it.
 *
 * @internal
 */
final readonly class NightPage
{
    /**
     * @param list<TableLine>     $tables
     * @param list<CandidateLine> $candidates the most votes first
     * @param int                 $votes      the members who voted
     * @param bool                $meets      whether the viewer may read who comes
     * @param list<MemberLine>    $members    in the order they signed up; empty when the viewer may not read them
     */
    public function __construct(
        public NightLine $line,
        public array $tables,
        public array $candidates,
        public int $votes,
        public VoteOutcome $outcome,
        public bool $meets,
        public array $members,
    ) {
    }
}

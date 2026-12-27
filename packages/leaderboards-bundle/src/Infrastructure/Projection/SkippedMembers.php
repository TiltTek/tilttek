<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Infrastructure\Projection;

use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;

/**
 * Logs what the projection skipped of a member whose identifier differs by final spaces only from one already kept.
 */
final readonly class SkippedMembers
{
    public function __construct(
        private string $projection,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param string $kept what the other member already has, such as `the score on the board "games"`
     */
    public function log(ResourceReference $member, string $kept): void
    {
        $this->logger?->error('The projection "{projection}" skipped {kept} of "{member}": this identifier differs by final spaces only from one that already has it. Correct one of the two, then rebuild the projection.', [
            'projection' => $this->projection,
            'member' => $member->toString(),
            'kept' => $kept,
        ]);
    }

    /**
     * Logs a week of a league left to be settled, for one of its members.
     */
    public function logWeek(string $board, string $week): void
    {
        $this->logger?->error('The projection "{projection}" left the week "{week}" of the league "{board}" to be settled: the identifier of one of its members differs by final spaces only from one that already has a tier. Correct one of the two, then settle the week.', [
            'projection' => $this->projection,
            'board' => $board,
            'week' => $week,
        ]);
    }
}

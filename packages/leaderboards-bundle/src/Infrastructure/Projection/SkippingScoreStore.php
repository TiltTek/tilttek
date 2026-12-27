<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Infrastructure\Projection;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\Circle;
use Tilttek\Leaderboards\Contribution;
use Tilttek\Leaderboards\Measure;
use Tilttek\Leaderboards\Ranking;
use Tilttek\Leaderboards\Score;
use Tilttek\Leaderboards\Store\ScoreStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The scores as the projection keeps them: one that a member whose identifier differs by final spaces only already has
 * is logged and skipped, so that one member does not stop the projection for all.
 */
final readonly class SkippingScoreStore implements ScoreStore
{
    public function __construct(
        private ScoreStore $scores,
        private SkippedMembers $skipped,
    ) {
    }

    #[Override]
    public function save(Score $score): void
    {
        try {
            $this->scores->save($score);
        } catch (IdentifierTaken) {
            $this->skipped->log($score->member, \sprintf('the score on the board "%s"', $score->board));
        }
    }

    #[Override]
    public function add(Contribution $contribution): bool
    {
        return $this->scores->add($contribution);
    }

    #[Override]
    public function remove(string $activity): array
    {
        return $this->scores->remove($activity);
    }

    #[Override]
    public function contributions(string $board, string $period, ResourceReference $member): array
    {
        return $this->scores->contributions($board, $period, $member);
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): array
    {
        return $this->scores->forget($since);
    }

    #[Override]
    public function expire(string $board, DateTimeImmutable $before): array
    {
        return $this->scores->expire($board, $before);
    }

    #[Override]
    public function keep(Score $score, Measure $measure, Ranking $ranking): bool
    {
        return $this->scores->keep($score, $measure, $ranking);
    }

    #[Override]
    public function delete(string $board, string $period, ResourceReference $member): void
    {
        $this->scores->delete($board, $period, $member);
    }

    #[Override]
    public function score(string $board, string $period, ResourceReference $member): ?Score
    {
        return $this->scores->score($board, $period, $member);
    }

    #[Override]
    public function top(string $board, string $period, int $limit, Ranking $ranking, ?Circle $among = null): array
    {
        return $this->scores->top($board, $period, $limit, $ranking, $among);
    }

    #[Override]
    public function ahead(Score $score, Ranking $ranking, ?Circle $among = null): int
    {
        return $this->scores->ahead($score, $ranking, $among);
    }

    #[Override]
    public function participants(string $board, string $period, ?Circle $among = null): int
    {
        return $this->scores->participants($board, $period, $among);
    }

    #[Override]
    public function of(ResourceReference $member): array
    {
        return $this->scores->of($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->scores->eraseMember($member);
    }
}

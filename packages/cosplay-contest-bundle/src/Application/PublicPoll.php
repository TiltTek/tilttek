<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\PublicVoteResult;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContestBundle\Application\Contract\BadgeReader;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * The vote of the public: one vote a badge, among the entries of the running order once it is published, or else the
 * registered ones. The badge is kept as a keyed hash, so that the table does not tell who voted for whom.
 */
final readonly class PublicPoll
{
    /** The bytes of a code past which no badge is asked for. */
    private const int CODE = 200;

    public function __construct(
        private ShowStore $shows,
        private ClockInterface $clock,
        #[SensitiveParameter]
        private string $secret,
        private ?BadgeReader $badges = null,
    ) {
    }

    /**
     * Whether a badge may vote now.
     *
     * @throws LogicException when the secret of the votes is empty: better on the first page opened than at the first vote
     */
    public function isOpen(Show $show): bool
    {
        if (!$this->badges instanceof BadgeReader) {
            return false;
        }

        if ('' === $this->secret) {
            throw new LogicException('The secret of the public vote is empty: set APP_SECRET, or "vote_secret" of "tilttek_cosplay_contest".');
        }

        return $show->timetable->isVoting($this->clock->now()) && $this->ballot($show) instanceof PublicVote;
    }

    /**
     * The ballot, or null when it would hold fewer than 2 or more than 100 entries.
     */
    public function ballot(Show $show): ?PublicVote
    {
        try {
            return $show->orderPublished && $show->order instanceof RunningOrder ? PublicVote::onStage($show->order) : PublicVote::of($show->registrations);
        } catch (InvalidCosplayContest) {
            return null;
        }
    }

    /**
     * @throws ContestRefused                   when the vote is closed, no badge has the code, or the badge already voted
     * @throws CosplayContestExceptionInterface when the entry is not on the ballot, or is the holder's own
     */
    public function cast(Show $show, #[SensitiveParameter] string $code, string $entry): void
    {
        $ballot = $this->isOpen($show) ? $this->ballot($show) : null;

        if (!$ballot instanceof PublicVote) {
            throw ContestRefused::noVote();
        }

        $contest = $show->contest->id;
        $badge = '' === $code || \strlen($code) > self::CODE || str_contains($code, "\0") || !mb_check_encoding($code, 'UTF-8') ? null : $this->badges?->read($contest, $code);

        if (!$badge instanceof Badge) {
            throw ContestRefused::badge();
        }

        $this->shows->vote($contest, $ballot->vote(hash_hmac('sha256', $contest."\0".$badge->id, hash_hkdf('sha256', $this->secret, 32, 'tilttek_cosplay_contest.badge')), $entry, $badge->holder));
    }

    /**
     * The count, or null for a contest without a public vote.
     */
    public function count(Show $show): ?PublicVoteResult
    {
        return $show->timetable->voteOpens instanceof DateTimeImmutable ? $this->ballot($show)?->count($this->shows->votes($show->contest->id)) : null;
    }
}

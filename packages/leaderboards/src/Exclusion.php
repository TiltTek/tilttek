<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\Exception\InvalidLeaderboard;
use Tilttek\Leaderboards\Period\Period;

/**
 * A member kept out of a board — of every board, without one — for a time, for irregular gains: from `from`, included,
 * to `until`, excluded. Their activity and scores stay; the rankings and the snapshots of the periods it overlaps leave
 * them out, the others moving up. Lifted, it leaves nobody out any more, as if it had never been decided, and stays in
 * the journal with its reason, the moment it was recorded and the moment it was lifted; nothing of it is shown to the
 * other members.
 */
final readonly class Exclusion
{
    public const int MAX_REASON_LENGTH = 500;

    public function __construct(
        public ResourceReference $member,
        public ?string $board,
        public DateTimeImmutable $from,
        public DateTimeImmutable $until,
        public string $reason,
        public DateTimeImmutable $recordedAt,
        public ?DateTimeImmutable $liftedAt = null,
    ) {
        if (null !== $board) {
            Names::check($board, 'board');
        }

        if ($until <= $from) {
            throw InvalidLeaderboard::because('An exclusion ends after it starts.');
        }

        // One pattern in UTF-8 counts characters, rejects an invalid sequence and the control characters but tab and line
        // feed, without needing mbstring.
        if ('' === trim($reason) || 1 !== preg_match(\sprintf('/\A[^\x00-\x08\x0B-\x1F\x7F]{1,%d}\z/u', self::MAX_REASON_LENGTH), $reason)) {
            throw InvalidLeaderboard::because(\sprintf('The reason of an exclusion is 1 to %d characters, without control characters.', self::MAX_REASON_LENGTH));
        }
    }

    public function isLifted(): bool
    {
        return $this->liftedAt instanceof DateTimeImmutable;
    }

    public function appliesTo(string $board): bool
    {
        return null === $this->board || $this->board === $board;
    }

    public function isInForceAt(DateTimeImmutable $moment): bool
    {
        return !$this->isLifted() && $this->from <= $moment && $moment < $this->until;
    }

    /**
     * Whether it leaves the member out of the period: not lifted, it overlaps the period; for a period without bounds
     * — since ever, or a sliding window —, it is in force now.
     */
    public function covers(Period $period, DateTimeImmutable $now): bool
    {
        if (!$period->start instanceof DateTimeImmutable || !$period->end instanceof DateTimeImmutable) {
            return $this->isInForceAt($now);
        }

        return !$this->isLifted() && $this->from < $period->end && $period->start < $this->until;
    }

    public function lift(DateTimeImmutable $at): self
    {
        return new self($this->member, $this->board, $this->from, $this->until, $this->reason, $this->recordedAt, $at);
    }

    /**
     * @return array{board: ?string, from: string, until: string, reason: string, recorded_at: string, lifted_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'board' => $this->board,
            'from' => $this->from->format(DateTimeInterface::ATOM),
            'until' => $this->until->format(DateTimeInterface::ATOM),
            'reason' => $this->reason,
            'recorded_at' => $this->recordedAt->format(DateTimeInterface::ATOM),
            'lifted_at' => $this->liftedAt?->format(DateTimeInterface::ATOM),
        ];
    }
}

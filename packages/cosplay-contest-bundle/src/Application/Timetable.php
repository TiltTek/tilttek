<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use DateInterval;
use DateTimeImmutable;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * When the show starts, when the judges score and when the public votes. Without a judging window the contest has no
 * jury, and without a voting window no public vote.
 */
final readonly class Timetable
{
    /**
     * @throws InvalidCosplayContest when a window has one end only, or does not close after it opens
     */
    public function __construct(
        public ?DateTimeImmutable $showAt = null,
        public ?DateTimeImmutable $judgingOpens = null,
        public ?DateTimeImmutable $judgingCloses = null,
        public ?DateTimeImmutable $voteOpens = null,
        public ?DateTimeImmutable $voteCloses = null,
    ) {
        if (!self::isWindow($judgingOpens, $judgingCloses) || !self::isWindow($voteOpens, $voteCloses)) {
            throw InvalidCosplayContest::because('A window has an opening and a later closing, or neither.');
        }
    }

    public static function isWindow(?DateTimeImmutable $opens, ?DateTimeImmutable $closes): bool
    {
        return $opens instanceof DateTimeImmutable ? $closes instanceof DateTimeImmutable && $opens < $closes : !$closes instanceof DateTimeImmutable;
    }

    /**
     * The instant so many seconds after the start of the show, or null when its start is not known.
     *
     * @param int<0, max> $seconds
     */
    public function at(int $seconds): ?DateTimeImmutable
    {
        return $this->showAt?->add(new DateInterval('PT'.$seconds.'S'));
    }

    public function isJudging(DateTimeImmutable $now): bool
    {
        return $this->judgingOpens instanceof DateTimeImmutable && $now >= $this->judgingOpens && $now < $this->judgingCloses;
    }

    public function isVoting(DateTimeImmutable $now): bool
    {
        return $this->voteOpens instanceof DateTimeImmutable && $now >= $this->voteOpens && $now < $this->voteCloses;
    }

    /**
     * Whether nobody scores nor votes any more.
     */
    public function isOver(DateTimeImmutable $now): bool
    {
        return (!$this->judgingCloses instanceof DateTimeImmutable || $now >= $this->judgingCloses) && (!$this->voteCloses instanceof DateTimeImmutable || $now >= $this->voteCloses);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Domain\Event\AwardsAnnounced;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * The awards: read by the organisers as the scores come, announced once the judging and the vote are over. Announced
 * awards are kept as they were, whatever is withdrawn or erased later.
 */
final readonly class Ceremony
{
    public function __construct(
        private ShowStore $shows,
        private JuryRoom $jury,
        private PublicPoll $poll,
        private ClockInterface $clock,
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * The awards as the scores and the votes give them now.
     *
     * @return list<Award>
     */
    public function preview(Show $show): array
    {
        return Awards::decide($show->registrations, $this->jury->standings($show), $this->poll->count($show), $show->bestInShow);
    }

    public function mayAnnounce(Show $show): bool
    {
        return $show->timetable->isOver($this->clock->now());
    }

    /**
     * Announces the awards; those already announced stay as they are, and are not told again.
     *
     * @throws ContestRefused  when the judging or the vote is not over, or no entry wins anything
     * @throws ContestNotFound
     */
    public function announce(string $contest): void
    {
        $isNew = true;
        $awards = $this->shows->change($contest, function (Show $show) use (&$isNew): Show {
            if (null !== $show->awards) {
                $isNew = false;

                return $show;
            }

            if (!$this->mayAnnounce($show)) {
                throw ContestRefused::tooEarly();
            }

            $awards = $this->preview($show);

            return [] === $awards ? throw ContestRefused::noAward() : $show->withAwards($awards);
        })->awards ?? [];

        if ($isNew) {
            $this->events->dispatch(new AwardsAnnounced($contest, $awards));
        }
    }

    /**
     * Takes back the awards, to announce them again after a correction.
     *
     * @throws ContestNotFound
     */
    public function retract(string $contest): void
    {
        $this->shows->change($contest, static fn (Show $show): Show => $show->withAwards(null));
    }
}

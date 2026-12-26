<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Domain\Event\RunningOrderPublished;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * The running order of a contest: drawn from a seed, changed by hand, then published.
 */
final readonly class Stage
{
    public function __construct(
        private ShowStore $shows,
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * Draws the order again, whatever was moved or scratched, and hides it until it is published.
     *
     * @throws CosplayContestExceptionInterface when the seed or the break is out of its shape
     * @throws ContestNotFound
     */
    public function draw(string $contest, string $seed, int $breakSeconds): void
    {
        $this->shows->change($contest, static fn (Show $show): Show => $show->withOrder($seed, RunningOrder::draw($show->registrations, $seed, null, $breakSeconds), false));
    }

    /**
     * @throws CosplayContestExceptionInterface when the entry is not in the order, or the position not in its division
     * @throws ContestNotFound|ContestRefused
     */
    public function move(string $contest, string $entry, int $position): void
    {
        $this->shows->change($contest, static fn (Show $show): Show => $show->withOrder($show->seed, self::order($show)->moveTo($entry, $position), $show->orderPublished));
    }

    /**
     * Takes out an entry that does not show up; it stays registered.
     *
     * @throws CosplayContestExceptionInterface when the entry is not in the order
     * @throws ContestNotFound|ContestRefused
     */
    public function scratch(string $contest, string $entry): void
    {
        $this->shows->change($contest, static fn (Show $show): Show => $show->withOrder($show->seed, self::order($show)->scratch($entry), $show->orderPublished));
    }

    /**
     * @throws ContestNotFound|ContestRefused
     */
    public function publish(string $contest, bool $published): void
    {
        $was = false;
        $show = $this->shows->change($contest, static function (Show $show) use ($published, &$was): Show {
            $was = $show->orderPublished;

            return $show->withOrder($show->seed, self::order($show), $published);
        });

        if ($published && !$was) {
            $this->events->dispatch(new RunningOrderPublished(self::order($show)));
        }
    }

    private static function order(Show $show): RunningOrder
    {
        return $show->order ?? throw ContestRefused::noOrder();
    }
}

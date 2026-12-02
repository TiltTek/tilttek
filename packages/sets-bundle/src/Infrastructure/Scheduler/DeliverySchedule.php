<?php

declare(strict_types=1);

namespace Tilttek\SetsBundle\Infrastructure\Scheduler;

use DateInterval;
use Override;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Tilttek\Sets\Exception\InvalidSet;
use Tilttek\SetsBundle\Infrastructure\Messenger\DeliverPendingCompletions;

/**
 * The schedule `tilttek_sets`: a `DeliverPendingCompletions` message at every interval, five minutes by default, so
 * that the completions whose handler failed are told again without waiting for their holders' holdings to change.
 *
 * Its state, its lock and the missed runs sent once come from `scheduler.schedules.tilttek_sets`, which the bundle
 * makes stateful; the handlers of the events stay idempotent for a message sent or delivered twice.
 */
#[AsSchedule(self::NAME)]
final readonly class DeliverySchedule implements ScheduleProviderInterface
{
    public const string NAME = 'tilttek_sets';

    private DeliverPendingCompletions $message;

    /**
     * @param string|int|DateInterval $frequency the interval between two runs: a relative format such as `5 minutes`,
     *                                           seconds, or an interval
     * @param int                     $limit     the most holders a run tells
     *
     * @throws InvalidSet when the limit is out of bounds
     */
    public function __construct(
        private string|int|DateInterval $frequency = '5 minutes',
        int $limit = DeliverPendingCompletions::LIMIT,
    ) {
        $this->message = new DeliverPendingCompletions($limit);
    }

    #[Override]
    public function getSchedule(): Schedule
    {
        return new Schedule()->add(RecurringMessage::every($this->frequency, $this->message));
    }
}

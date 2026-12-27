<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Event;

use Tilttek\CosplayContest\RunningOrder;

/**
 * The running order can be read by everybody.
 */
final readonly class RunningOrderPublished
{
    public function __construct(
        public RunningOrder $order,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\SessionScheduler\Contract\DateProposer;
use Tilttek\SessionScheduler\DateProposal;

/**
 * Keeps the dates put to the members.
 */
final class PolledDates implements DateProposer
{
    /** @var list<DateProposal> */
    public array $proposals = [];

    #[Override]
    public function propose(DateProposal $proposal): void
    {
        $this->proposals[] = $proposal;
    }
}

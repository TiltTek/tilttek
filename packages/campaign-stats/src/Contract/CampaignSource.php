<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Contract;

use Tilttek\CampaignStats\Milestone;
use Tilttek\CampaignStats\Period;
use Tilttek\CampaignStats\Roll;
use Tilttek\CampaignStats\Session;

/**
 * Where the statistics read a campaign: the play log, the scheduler, the progression and the dice already keep it, so
 * an adapter reads them and nothing is stored twice.
 *
 * Each method yields what falls within the period, every item when it is null, in any order; a generator is enough,
 * since the statistics stop reading past their bound.
 */
interface CampaignSource
{
    /**
     * @return iterable<Session>
     */
    public function sessions(string $campaign, ?Period $period): iterable;

    /**
     * @return iterable<Milestone>
     */
    public function milestones(string $campaign, ?Period $period): iterable;

    /**
     * @return iterable<Roll>
     */
    public function rolls(string $campaign, ?Period $period): iterable;
}

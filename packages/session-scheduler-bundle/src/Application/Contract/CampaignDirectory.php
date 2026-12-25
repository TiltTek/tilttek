<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

/**
 * The campaigns of the application: their names, who schedules them, and who sits at their table.
 */
interface CampaignDirectory
{
    /**
     * The names of the campaigns, by identifier; one that is no more is left out.
     *
     * @param list<string> $campaigns
     *
     * @return array<string, string>
     */
    public function names(array $campaigns): array;

    /**
     * The campaigns the member may create a series for, their names by identifier; none for one who may not.
     *
     * @return array<string, string>
     */
    public function runBy(string $member): array;

    /**
     * The members a series of the campaign is made of, its players and those who may run a session. The forms list them
     * all: give a few hundred at most.
     *
     * @return list<string>
     */
    public function members(string $campaign): array;
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;

/**
 * Nobody creates a series on the screens, until the application gives its campaigns.
 */
final readonly class NoCampaigns implements CampaignDirectory
{
    #[Override]
    public function names(array $campaigns): array
    {
        return [];
    }

    #[Override]
    public function runBy(string $member): array
    {
        return [];
    }

    #[Override]
    public function members(string $campaign): array
    {
        return [];
    }
}

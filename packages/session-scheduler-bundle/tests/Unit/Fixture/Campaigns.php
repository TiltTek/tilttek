<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;

/**
 * A campaign of `gm`, another of `other`; the test changes them.
 */
final class Campaigns implements CampaignDirectory
{
    /** @var array<string, string> */
    public array $names = ['crypt' => 'The crypt', 'tower' => 'The tower'];

    /** @var array<string, string> by campaign */
    public array $runBy = ['crypt' => 'gm', 'tower' => 'other'];

    /** @var array<string, list<string>> */
    public array $members = ['crypt' => ['gm', 'ada', 'bob', 'sub'], 'tower' => ['other', 'eve']];

    public int $asked = 0;

    /** @var array<mixed> what was asked last */
    public array $last = [];

    #[Override]
    public function names(array $campaigns): array
    {
        ++$this->asked;
        $this->last = $campaigns;

        return array_intersect_key($this->names, array_flip($campaigns));
    }

    #[Override]
    public function runBy(string $member): array
    {
        return array_intersect_key($this->names, array_filter($this->runBy, static fn (string $by): bool => $by === $member));
    }

    #[Override]
    public function members(string $campaign): array
    {
        return $this->members[$campaign] ?? [];
    }
}

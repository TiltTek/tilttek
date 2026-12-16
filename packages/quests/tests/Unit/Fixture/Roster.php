<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit\Fixture;

use Phil\Resource\ResourceReference;
use Tilttek\Quests\Contract\TeamMembership;

/**
 * Teams whose members may leave during a test: everyone belongs to every team until they leave one.
 */
final class Roster implements TeamMembership
{
    /** @var array<string, true> */
    private array $departed = [];

    public function leave(string $member, string $team): void
    {
        $this->departed[$member.'@'.$team] = true;
    }

    public function isMember(ResourceReference $member, ResourceReference $team): bool
    {
        return !isset($this->departed[$member->toString().'@'.$team->toString()]);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

/**
 * The member who looks, and the groups each one plays in.
 */
final class Access implements PlayerAccess
{
    public ?string $member = null;

    /** @var array<string, array<string, string>> the names of the groups, by member then by group */
    public array $groups = [];

    #[Override]
    public function member(): ?string
    {
        return $this->member;
    }

    #[Override]
    public function groups(string $member): array
    {
        return $this->groups[$member] ?? [];
    }
}

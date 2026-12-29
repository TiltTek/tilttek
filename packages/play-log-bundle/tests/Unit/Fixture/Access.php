<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Closure;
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

    /** What another request does while the groups are read. */
    public ?Closure $meanwhile = null;

    #[Override]
    public function groups(string $member): array
    {
        if ($this->meanwhile instanceof Closure) {
            ($this->meanwhile)();
        }

        return $this->groups[$member] ?? [];
    }
}

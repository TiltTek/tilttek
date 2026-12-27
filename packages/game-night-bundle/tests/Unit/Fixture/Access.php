<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;

/**
 * The member who looks, those who plan nights and those who manage them all.
 */
final class Access implements NightAccess
{
    public ?string $member = null;

    /** @var list<string> */
    public array $planners = [];

    /** @var list<string> */
    public array $managers = [];

    /** @var ?Closure(): void what somebody else does once, after a night was read and before it is changed */
    public ?Closure $meanwhile = null;

    #[Override]
    public function member(): ?string
    {
        return $this->member;
    }

    #[Override]
    public function plans(string $member): bool
    {
        return \in_array($member, $this->planners, true);
    }

    #[Override]
    public function manages(string $member): bool
    {
        $meanwhile = $this->meanwhile;
        $this->meanwhile = null;

        if ($meanwhile instanceof Closure) {
            $meanwhile();
        }

        return \in_array($member, $this->managers, true);
    }
}

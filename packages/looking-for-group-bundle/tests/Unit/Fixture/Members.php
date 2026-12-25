<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Listings\Contract\BlockList;
use Phil\Listings\Contract\MemberAges;
use Phil\Listings\MemberId;
use Phil\MatchmakingBundle\Domain\Contract\Participation;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * The members of a test, all adults allowed to take part and blocking no one, and the events, kept, then given to the test's
 * listener when it has one.
 */
final class Members implements BlockList, EventDispatcherInterface, MemberAges, Participation
{
    /** @var list<string> */
    public array $refused = [];

    /** @var list<object> */
    public array $events = [];

    /** @var (Closure(object): void)|null */
    public ?Closure $listener = null;

    #[Override]
    public function isBlocked(MemberId $one, MemberId $other): bool
    {
        return false;
    }

    #[Override]
    public function ageOf(MemberId $member, DateTimeImmutable $at): int
    {
        return 30;
    }

    #[Override]
    public function allows(MemberId $member): bool
    {
        return !\in_array($member->value, $this->refused, true);
    }

    #[Override]
    public function dispatch(object $event): object
    {
        $this->events[] = $event;

        if ($this->listener instanceof Closure) {
            ($this->listener)($event);
        }

        return $event;
    }
}

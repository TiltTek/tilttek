<?php

declare(strict_types=1);

namespace Tilttek\Activity;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Activity\Contract\OutOfPlay;

/**
 * The members out of play named one by one, with the application's own answers — the staff by their role, the robots
 * by their flag —: a member any of them excludes is out of play.
 */
final readonly class OutOfPlayMembers implements OutOfPlay
{
    /**
     * @var array<string, ResourceReference>
     */
    private array $members;

    /**
     * @var list<OutOfPlay>
     */
    private array $others;

    /**
     * @param iterable<ResourceReference> $members
     * @param iterable<OutOfPlay>         $others
     */
    public function __construct(iterable $members = [], iterable $others = [])
    {
        $named = [];

        foreach ($members as $member) {
            $named[$member->toString()] = $member;
        }

        $list = [];

        foreach ($others as $other) {
            $list[] = $other;
        }

        $this->members = $named;
        $this->others = $list;
    }

    /**
     * @param array<array-key, string> $members references such as `member:44`
     * @param iterable<OutOfPlay>      $others
     */
    public static function of(array $members, iterable $others = []): self
    {
        return new self(array_map(ResourceReference::fromString(...), $members), $others);
    }

    #[Override]
    public function excludes(ResourceReference $member): bool
    {
        return \array_key_exists($member->toString(), $this->members)
            || array_any($this->others, static fn (OutOfPlay $other): bool => $other->excludes($member));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Closure;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Profile;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\ProfileStore;

/**
 * Profiles in memory, where another gesture gets there first: it is played just before the next writing, as a
 * concurrent request would.
 */
final class RacingProfileStore implements ProfileStore
{
    /**
     * @var (Closure(Profile): Profile)|null
     */
    public ?Closure $rival = null;

    public function __construct(
        private readonly InMemoryProfileStore $store = new InMemoryProfileStore(),
    ) {
    }

    #[Override]
    public function get(ResourceReference $member): Profile
    {
        return $this->store->get($member);
    }

    #[Override]
    public function save(Profile $profile): void
    {
        $this->play($profile->member);
        $this->store->save($profile);
    }

    #[Override]
    public function update(ResourceReference $member, callable $change): Profile
    {
        $this->play($member);

        return $this->store->update($member, $change);
    }

    #[Override]
    public function erase(ResourceReference $member): bool
    {
        return $this->store->erase($member);
    }

    private function play(ResourceReference $member): void
    {
        if ($this->rival instanceof Closure) {
            $this->store->save(($this->rival)($this->store->get($member)));
            $this->rival = null;
        }
    }
}

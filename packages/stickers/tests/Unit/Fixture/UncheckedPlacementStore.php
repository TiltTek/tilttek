<?php

declare(strict_types=1);

namespace Tilttek\Stickers\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Stickers\Contract\PlacementStore;
use Tilttek\Stickers\Limits;
use Tilttek\Stickers\Placement;
use Tilttek\Stickers\Store\InMemoryPlacementStore;

/**
 * A placement store that adds without counting: it shows what the early refusal of Stickers alone does, as the count
 * of the store does not stand behind it.
 */
final readonly class UncheckedPlacementStore implements PlacementStore
{
    public function __construct(
        private InMemoryPlacementStore $store = new InMemoryPlacementStore(),
    ) {
    }

    #[Override]
    public function add(Placement $placement, Limits $limits): void
    {
        $this->store->replace($placement);
    }

    #[Override]
    public function replace(Placement $placement): void
    {
        $this->store->replace($placement);
    }

    #[Override]
    public function get(string $id): ?Placement
    {
        return $this->store->get($id);
    }

    #[Override]
    public function remove(string $id): bool
    {
        return $this->store->remove($id);
    }

    #[Override]
    public function onSurface(ResourceReference $surface): array
    {
        return $this->store->onSurface($surface);
    }

    #[Override]
    public function ofHolder(ResourceReference $holder): array
    {
        return $this->store->ofHolder($holder);
    }

    #[Override]
    public function eraseHolder(ResourceReference $holder): int
    {
        return $this->store->eraseHolder($holder);
    }

    #[Override]
    public function eraseSurface(ResourceReference $surface): int
    {
        return $this->store->eraseSurface($surface);
    }
}

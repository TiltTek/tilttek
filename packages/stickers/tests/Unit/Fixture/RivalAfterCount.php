<?php

declare(strict_types=1);

namespace Tilttek\Stickers\Tests\Unit\Fixture;

use Closure;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Stickers\Contract\PlacementStore;
use Tilttek\Stickers\Limits;
use Tilttek\Stickers\Placement;
use Tilttek\Stickers\Store\InMemoryPlacementStore;

/**
 * A placement store where another request runs between a count and the write that follows it: the rival given runs
 * once, right after the first count of a surface — or of a holder — has been answered, as a request of another process
 * would.
 */
final class RivalAfterCount implements PlacementStore
{
    /**
     * @var (Closure(): void)|null
     */
    private ?Closure $rival = null;

    private string $after = '';

    public function __construct(
        private readonly InMemoryPlacementStore $store = new InMemoryPlacementStore(),
    ) {
    }

    /**
     * @param 'onSurface'|'ofHolder' $after the count the rival follows
     * @param Closure(): void        $rival
     */
    public function racing(string $after, Closure $rival): void
    {
        $this->after = $after;
        $this->rival = $rival;
    }

    #[Override]
    public function add(Placement $placement, Limits $limits): void
    {
        $this->store->add($placement, $limits);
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
        $placements = $this->store->onSurface($surface);
        $this->race('onSurface');

        return $placements;
    }

    #[Override]
    public function ofHolder(ResourceReference $holder): array
    {
        $placements = $this->store->ofHolder($holder);
        $this->race('ofHolder');

        return $placements;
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

    private function race(string $count): void
    {
        $rival = $this->rival;

        if ($count !== $this->after || !$rival instanceof Closure) {
            return;
        }

        $this->rival = null;
        $rival();
    }
}

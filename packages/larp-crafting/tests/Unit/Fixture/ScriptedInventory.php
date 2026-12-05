<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Crafting\Contract\Inventory;
use Tilttek\Crafting\Craft;
use Tilttek\Crafting\Store\InMemoryInventory;

/**
 * An inventory in memory that a test scripts: finds that miss a number of times — a craft applied by another request
 * not seen yet —, and the crafts applied, in order.
 */
final class ScriptedInventory implements Inventory
{
    public readonly InMemoryInventory $inventory;

    public int $blindFinds = 0;

    /** @var list<string> */
    public array $applied = [];

    public function __construct()
    {
        $this->inventory = new InMemoryInventory([
            'iron' => ['metal'],
            'steel' => ['metal'],
        ]);
    }

    #[Override]
    public function holdings(ResourceReference $holder): iterable
    {
        return $this->inventory->holdings($holder);
    }

    #[Override]
    public function find(string $key): ?Craft
    {
        if ($this->blindFinds > 0) {
            --$this->blindFinds;

            return null;
        }

        return $this->inventory->find($key);
    }

    #[Override]
    public function apply(Craft $craft): bool
    {
        $applied = $this->inventory->apply($craft);

        if ($applied) {
            $this->applied[] = $craft->key;
        }

        return $applied;
    }
}

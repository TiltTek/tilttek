<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards\Tests\Unit\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionObject;
use Tilttek\Leaderboards\Store\ExclusionStore;
use Tilttek\Leaderboards\Store\InMemoryExclusionStore;

#[CoversClass(InMemoryExclusionStore::class)]
final class InMemoryExclusionStoreTest extends ExclusionStoreTestCase
{
    protected function store(): ExclusionStore
    {
        return new InMemoryExclusionStore();
    }

    public function testResetLeavesTheStoreAsNew(): void
    {
        $store = new InMemoryExclusionStore();

        foreach (new ReflectionObject($store)->getProperties() as $property) {
            $property->setValue($store, \is_int($property->getValue($store)) ? 7 : ['kept']);
        }

        $store->reset();

        self::assertEquals(new InMemoryExclusionStore(), $store);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Loot;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Collections\Loot\InMemoryLootStore;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootStore;

#[CoversClass(InMemoryLootStore::class)]
#[CoversClass(LootDrop::class)]
final class InMemoryLootStoreTest extends LootStoreTestCase
{
    public function testAResetEmptiesTheStore(): void
    {
        $store = new InMemoryLootStore();
        $store->add(new LootDrop('a1', ResourceReference::fromString('member:1'), '2026-12-12', 'quest.completed', 'pirate', hash('sha256', 'a1'), 'c1', new DateTimeImmutable('2026-12-12 12:00:00 UTC')));

        $store->reset();

        self::assertNull($store->find('a1'));
    }

    #[Override]
    protected function store(): LootStore
    {
        return new InMemoryLootStore();
    }
}

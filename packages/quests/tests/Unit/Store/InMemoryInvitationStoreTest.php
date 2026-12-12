<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionObject;
use Tilttek\Quests\Store\InMemoryInvitationStore;
use Tilttek\Quests\Store\InvitationStore;

#[CoversClass(InMemoryInvitationStore::class)]
final class InMemoryInvitationStoreTest extends InvitationStoreTestCase
{
    protected function store(): InvitationStore
    {
        return new InMemoryInvitationStore();
    }

    public function testResetLeavesTheStoreAsNew(): void
    {
        $store = new InMemoryInvitationStore();

        foreach (new ReflectionObject($store)->getProperties() as $property) {
            $property->setValue($store, \is_int($property->getValue($store)) ? 7 : ['kept']);
        }

        $store->reset();

        self::assertEquals(new InMemoryInvitationStore(), $store);
    }
}

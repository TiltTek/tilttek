<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Store;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Collections\Loot\LootStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalLootStore;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Database;

#[CoversClass(DbalLootStore::class)]
final class DbalLootStoreTest extends LootStoreTestCase
{
    #[Override]
    protected function store(): LootStore
    {
        return new DbalLootStore(Database::connection());
    }
}

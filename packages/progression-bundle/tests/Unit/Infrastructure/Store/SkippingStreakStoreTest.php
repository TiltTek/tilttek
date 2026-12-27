<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Store;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Progression\Store\InMemoryStreakStore;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalStreakStore;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippedIdentifiers;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingStreakStore;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Database;

#[CoversClass(SkippingStreakStore::class)]
final class SkippingStreakStoreTest extends StreakStoreTestCase
{
    protected function store(): StreakStore
    {
        return new SkippingStreakStore(new DbalStreakStore(Database::connection()), new SkippedIdentifiers('progression'));
    }

    public function testAnotherStoreIsNotAskedForAConflict(): void
    {
        $store = new SkippingStreakStore(new InMemoryStreakStore(), new SkippedIdentifiers('progression'));

        self::assertNull($store->state('daily', ResourceReference::of('member', 'ann')));
    }
}

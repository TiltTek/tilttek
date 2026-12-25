<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit\Store;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;

#[CoversClass(InMemoryRelationshipStore::class)]
final class InMemoryRelationshipStoreTest extends RelationshipStoreContractTestCase
{
    #[Override]
    protected function emptyStore(): RelationshipStoreInterface
    {
        return new InMemoryRelationshipStore();
    }
}

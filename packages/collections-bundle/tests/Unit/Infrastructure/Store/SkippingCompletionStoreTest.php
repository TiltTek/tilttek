<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Collections\SetCompletion;
use Tilttek\Collections\Store\CompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\IgnoringFinalSpaces;

#[CoversClass(SkippingCompletionStore::class)]
final class SkippingCompletionStoreTest extends CompletionStoreTestCase
{
    use IgnoringFinalSpaces;

    #[Override]
    protected function store(): CompletionStore
    {
        return new SkippingCompletionStore(new DbalCompletionStore(Database::connection()));
    }

    public function testASetRefusedIsNotAddedEvenWithoutALogger(): void
    {
        $store = new SkippingCompletionStore(new DbalCompletionStore($this->connection()));

        self::assertTrue($store->add(new SetCompletion('crew', ResourceReference::of('member', 'ann'), new DateTimeImmutable('2026-11-01 UTC'))));
        self::assertFalse($store->add(new SetCompletion('crew', ResourceReference::of('member', 'ann '), new DateTimeImmutable('2026-11-02 UTC'))));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Store\CompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\QuestsBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\QuestsBundle\Tests\Unit\Infrastructure\IgnoringFinalSpaces;

#[CoversClass(SkippingCompletionStore::class)]
final class SkippingCompletionStoreTest extends CompletionStoreTestCase
{
    use IgnoringFinalSpaces;

    protected function store(): CompletionStore
    {
        return new SkippingCompletionStore(new DbalCompletionStore(Database::connection()), 'quests');
    }

    public function testACompletionRefusedIsNotAddedEvenWithoutALogger(): void
    {
        $store = new SkippingCompletionStore(new DbalCompletionStore($this->connection()), 'quests');
        $kept = new Completion('walk', '', ResourceReference::of('member', 'ann'), new DateTimeImmutable('2026-11-01 UTC'), 'a1');
        $refused = new Completion('walk', '', ResourceReference::of('member', 'ann '), new DateTimeImmutable('2026-11-02 UTC'), 'b1');

        self::assertTrue($store->add($kept));
        self::assertFalse($store->add($refused));
        self::assertTrue($store->skipped($refused));
        self::assertFalse($store->skipped($kept));
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Store\InMemoryClaimStore;

#[CoversClass(InMemoryClaimStore::class)]
final class InMemoryClaimStoreTest extends ClaimStoreTestCase
{
    public function testTheStoreIsEmptiedBetweenTwoRequests(): void
    {
        $store = new InMemoryClaimStore();
        $store->add(new Claim('a1', ClaimKind::Request, 'gm', ResourceReference::of('member', '1'), 'Mine.', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $store->reset();

        self::assertNull($store->get('a1'));
    }

    #[Override]
    protected function store(): ClaimStore
    {
        return new InMemoryClaimStore();
    }
}

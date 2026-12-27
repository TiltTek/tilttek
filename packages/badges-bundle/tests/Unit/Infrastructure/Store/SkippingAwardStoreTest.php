<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Badges\Award;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalAwardStore;
use Tilttek\BadgesBundle\Infrastructure\Projection\SkippingAwardStore;
use Tilttek\BadgesBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\BadgesBundle\Tests\Unit\Infrastructure\IgnoringFinalSpaces;

#[CoversClass(SkippingAwardStore::class)]
final class SkippingAwardStoreTest extends AwardStoreTestCase
{
    use IgnoringFinalSpaces;

    #[Override]
    protected function store(): AwardStore
    {
        return new SkippingAwardStore(new DbalAwardStore(Database::connection()), 'badges');
    }

    public function testAnAwardRefusedIsNotAddedEvenWithoutALogger(): void
    {
        $awards = new DbalAwardStore($this->connection());
        $store = new SkippingAwardStore($awards, 'badges');
        $store->add(new Award('gold', ResourceReference::of('member', 'ann'), 1, new DateTimeImmutable('2026-11-01 UTC')));

        self::assertFalse($store->add(new Award('gold', ResourceReference::of('member', 'ann '), 1, new DateTimeImmutable('2026-11-02 UTC'))));
        self::assertSame([], $awards->of(ResourceReference::of('member', 'ann ')));
    }
}

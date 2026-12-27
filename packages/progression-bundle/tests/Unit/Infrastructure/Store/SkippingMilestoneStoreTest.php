<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Store\MilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\DbalMilestoneStore;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippedIdentifiers;
use Tilttek\ProgressionBundle\Infrastructure\Projection\SkippingMilestoneStore;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\ProgressionBundle\Tests\Unit\Infrastructure\IgnoringFinalSpaces;

#[CoversClass(SkippedIdentifiers::class)]
#[CoversClass(SkippingMilestoneStore::class)]
final class SkippingMilestoneStoreTest extends MilestoneStoreTestCase
{
    use IgnoringFinalSpaces;

    protected function store(): MilestoneStore
    {
        return new SkippingMilestoneStore(new DbalMilestoneStore(Database::connection()), new SkippedIdentifiers('progression'));
    }

    public function testAMilestoneRefusedIsNotReachedEvenWithoutALogger(): void
    {
        $store = new SkippingMilestoneStore(new DbalMilestoneStore($this->connection()), new SkippedIdentifiers('progression'));

        $ann = ResourceReference::of('member', 'ann');
        $other = ResourceReference::of('member', 'ann ');

        self::assertTrue($store->reach(new ReachedMilestone('player', 'first', $ann, $ann, '', new DateTimeImmutable('2026-11-01 UTC'), 'a1')));
        self::assertFalse($store->reach(new ReachedMilestone('player', 'first', $other, $other, '', new DateTimeImmutable('2026-11-02 UTC'), 'b1')));
    }
}

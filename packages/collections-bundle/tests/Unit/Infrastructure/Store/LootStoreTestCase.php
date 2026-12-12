<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootStore;

/**
 * The contract every loot store passes.
 */
abstract class LootStoreTestCase extends TestCase
{
    abstract protected function store(): LootStore;

    public function testAnActivityDropsOnce(): void
    {
        $store = $this->store();
        $drop = $this->drop('a1', 'member:1', '2026-12-12 12:00:00');

        self::assertTrue($store->add($drop));
        self::assertFalse($store->add($this->drop('a1', 'member:2', '2026-12-13 12:00:00')));
        self::assertNull($store->find('a2'));

        $found = $store->find('a1') ?? self::fail('Not found.');
        self::assertSame($drop->toArray(), $found->toArray());
    }

    public function testTheDropsOfAMemberAreCountedByDay(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $store->add($this->drop('a1', 'member:1', '2026-12-12 12:00:00'));
        $store->add($this->drop('a2', 'member:1', '2026-12-12 13:00:00'));
        $store->add($this->drop('a3', 'member:1', '2026-12-13 12:00:00'));
        $store->add($this->drop('a4', 'member:2', '2026-12-12 12:00:00'));

        self::assertSame(2, $store->countOn($one, '2026-12-12'));
        self::assertSame(1, $store->countOn($one, '2026-12-13'));
        self::assertSame(0, $store->countOn($one, '2026-12-14'));
    }

    public function testAMembersDropsComeInOrder(): void
    {
        $store = $this->store();
        $store->add($this->drop('a3', 'member:1', '2026-12-12 12:00:00'));
        $store->add($this->drop('a1', 'member:1', '2026-12-13 12:00:00'));
        $store->add($this->drop('a2', 'member:1', '2026-12-12 12:00:00'));
        $store->add($this->drop('a4', 'member:2', '2026-12-11 12:00:00'));

        self::assertSame(['a2', 'a3', 'a1'], array_map(static fn (LootDrop $drop): string => $drop->activity, $store->ofMember(ResourceReference::fromString('member:1'))));
        self::assertSame([], $store->ofMember(ResourceReference::fromString('member:3')));
    }

    public function testDropsAreForgottenFromAMoment(): void
    {
        $store = $this->store();
        $store->add($this->drop('a1', 'member:1', '2026-12-11 12:00:00'));
        $store->add($this->drop('a2', 'member:1', '2026-12-12 12:00:00'));
        $store->add($this->drop('a3', 'member:2', '2026-12-13 12:00:00'));

        self::assertSame(2, $store->forget(new DateTimeImmutable('2026-12-12 12:00:00 UTC')));
        self::assertNotNull($store->find('a1'));
        self::assertNull($store->find('a2'));
        self::assertSame(1, $store->forget(null));
        self::assertNull($store->find('a1'));
    }

    public function testAMembersDropsAreErased(): void
    {
        $store = $this->store();
        $store->add($this->drop('a1', 'member:1', '2026-12-12 12:00:00'));
        $store->add($this->drop('a2', 'member:1', '2026-12-12 13:00:00'));
        $store->add($this->drop('a3', 'member:2', '2026-12-12 12:00:00'));

        self::assertSame(2, $store->eraseMember(ResourceReference::fromString('member:1')));
        self::assertSame(0, $store->eraseMember(ResourceReference::fromString('member:1')));
        self::assertNotNull($store->find('a3'));
    }

    private function drop(string $activity, string $member, string $at): LootDrop
    {
        $moment = new DateTimeImmutable($at.' UTC');

        return new LootDrop($activity, ResourceReference::fromString($member), $moment->format('Y-m-d'), 'quest.completed', 'pirate', hash('sha256', $activity), 'copy-'.$activity, $moment);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Source;
use Tilttek\Collections\Store\CopyStore;

/**
 * The contract every copy store passes.
 */
abstract class CopyStoreTestCase extends TestCase
{
    abstract protected function store(): CopyStore;

    public function testACopyIsWrittenOnce(): void
    {
        $store = $this->store();
        $copy = $this->copy('c1', 'member:1', '2026-11-07 12:00:00', tradable: false);

        self::assertTrue($store->add($copy, CollectionKey::fromString('key:c1')));
        self::assertFalse($store->add($this->copy('c1', 'member:2', '2026-11-08 12:00:00'), CollectionKey::fromString('key:c1')));
        self::assertNull($store->find('c2'));

        $found = $store->find('c1') ?? self::fail('Not found.');
        self::assertSame(['c1', 'pirate', 'member:1', Source::Gift, false, false, false], [$found->id, $found->item, $found->owner->toString(), $found->source, $found->tradable, $found->moved, $found->foil]);
        self::assertSame($copy->acquiredAt->getTimestamp(), $found->acquiredAt->getTimestamp());
    }

    public function testAFoilCopyStaysFoilWhenItMoves(): void
    {
        $store = $this->store();
        $store->add(new Copy('f1', 'pirate', ResourceReference::fromString('member:1'), Source::Loot, new DateTimeImmutable('2026-12-12 12:00:00 UTC'), foil: true), CollectionKey::fromString('key:f1'));
        $store->reassign('f1', ResourceReference::fromString('member:1'), ResourceReference::fromString('member:2'));

        $found = $store->find('f1') ?? self::fail('Not found.');
        self::assertSame([true, true, Source::Loot], [$found->foil, $found->moved, $found->source]);
    }

    public function testACopyIsConsumedByItsOwnerEvenAfterATrade(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c1'));
        $store->add($this->copy('c2', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c2'));
        $store->reassign('c2', $one, $two);

        self::assertFalse($store->consume('c1', $two));
        self::assertFalse($store->consume('c9', $one));
        self::assertTrue($store->consume('c2', $two));
        self::assertTrue($store->consume('c1', $one));
        self::assertFalse($store->consume('c1', $one));
        self::assertNull($store->find('c1'));
        self::assertNull($store->find('c2'));
    }

    public function testAMembersCopiesComeInOrder(): void
    {
        $store = $this->store();
        $store->add($this->copy('c3', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c3'));
        $store->add($this->copy('c1', 'member:1', '2026-11-08 12:00:00'), CollectionKey::fromString('key:c1'));
        $store->add($this->copy('c2', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c2'));
        $store->add($this->copy('c4', 'member:2', '2026-11-01 12:00:00'), CollectionKey::fromString('key:c4'));

        self::assertSame(['c2', 'c3', 'c1'], array_map(static fn (Copy $copy): string => $copy->id, $store->ofMember(ResourceReference::fromString('member:1'))));
        self::assertSame([], $store->ofMember(ResourceReference::fromString('member:3')));
    }

    public function testACopyIsReassignedFromItsOwnerOnly(): void
    {
        $store = $this->store();
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c1'));

        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');

        self::assertFalse($store->reassign('c1', $two, $one));
        self::assertFalse($store->reassign('c9', $one, $two));
        self::assertTrue($store->reassign('c1', $one, $two));

        $moved = $store->find('c1') ?? self::fail('Not found.');
        self::assertSame(['member:2', true], [$moved->owner->toString(), $moved->moved]);
        self::assertSame([], $store->ofMember($one));
    }

    public function testACopyIsTakenBackFromItsFirstMemberOnly(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c1'));
        $store->add($this->copy('c2', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c2'));
        $store->reassign('c2', $one, $two);
        $store->reassign('c2', $two, $one);

        self::assertFalse($store->takeBack(CollectionKey::fromString('key:c1'), $two));
        self::assertFalse($store->takeBack(CollectionKey::fromString('key:c2'), $one));
        self::assertFalse($store->takeBack(CollectionKey::fromString('key:c9'), $one));
        self::assertTrue($store->takeBack(CollectionKey::fromString('key:c1'), $one));
        self::assertNull($store->find('c1'));
        self::assertNotNull($store->find('c2'));
    }

    public function testCopiesOfASourceAreForgottenFromAMomentUnlessTheyMoved(): void
    {
        $store = $this->store();
        $store->add($this->copy('d1', 'member:1', '2026-11-06 12:00:00', Source::Daily), CollectionKey::fromString('key:d1'));
        $store->add($this->copy('d2', 'member:1', '2026-11-07 12:00:00', Source::Daily), CollectionKey::fromString('key:d2'));
        $store->add($this->copy('d3', 'member:1', '2026-11-08 12:00:00', Source::Daily), CollectionKey::fromString('key:d3'));
        $store->add($this->copy('d4', 'member:1', '2026-11-08 12:00:00', Source::Daily), CollectionKey::fromString('key:d4'));
        $store->add($this->copy('g1', 'member:1', '2026-11-08 12:00:00', Source::Gift), CollectionKey::fromString('key:g1'));
        $store->reassign('d4', ResourceReference::fromString('member:1'), ResourceReference::fromString('member:2'));

        self::assertSame(2, $store->forget(Source::Daily, new DateTimeImmutable('2026-11-07 12:00:00 UTC')));
        self::assertSame(['d1', 'g1'], array_map(static fn (Copy $copy): string => $copy->id, $store->ofMember(ResourceReference::fromString('member:1'))));
        self::assertSame(1, $store->forget(Source::Daily, null));
        self::assertSame(0, $store->forget(Source::Pack, null));
        self::assertNotNull($store->find('d4'));
        self::assertNotNull($store->find('g1'));
    }

    public function testAnOwnersCopiesAreErased(): void
    {
        $store = $this->store();
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c1'));
        $store->add($this->copy('c2', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c2'));
        $store->add($this->copy('c3', 'member:2', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c3'));

        self::assertSame(2, $store->eraseOwner(ResourceReference::fromString('member:1')));
        self::assertSame(0, $store->eraseOwner(ResourceReference::fromString('member:1')));
        self::assertNotNull($store->find('c3'));
    }

    public function testAKeyIsKeptApartFromTheCopyItGave(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:b'));
        $store->add($this->copy('c2', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:a'));
        $store->reassign('c1', $one, $two);

        self::assertSame('c1', $store->given(CollectionKey::fromString('key:b'))?->id);
        self::assertNull($store->given(CollectionKey::fromString('key:c')));
        self::assertSame([['key' => 'key:a', 'copy' => 'c2'], ['key' => 'key:b', 'copy' => 'c1']], $store->claimsOf($one));
        self::assertSame([], $store->claimsOf($two));
        self::assertFalse($store->add($this->copy('c3', 'member:1', '2026-11-08 12:00:00'), CollectionKey::fromString('key:b')));
        self::assertNull($store->find('c3'));
    }

    public function testErasingAMemberForgetsTheKeysOfTheCopiesTheyTradedAway(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');
        $store->add($this->copy('c1', 'member:1', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c1'));
        $store->add($this->copy('c2', 'member:2', '2026-11-07 12:00:00'), CollectionKey::fromString('key:c2'));
        $store->reassign('c1', $one, $two);

        self::assertSame(0, $store->eraseOwner($one));
        self::assertSame([], $store->claimsOf($one));
        self::assertNull($store->given(CollectionKey::fromString('key:c1')));
        self::assertSame(['c1', 'c2'], array_map(static fn (Copy $copy): string => $copy->id, $store->ofMember($two)));
        self::assertSame([['key' => 'key:c2', 'copy' => 'c2']], $store->claimsOf($two));
    }

    public function testTheKeyOfARemovedCopyMayGiveAgain(): void
    {
        $store = $this->store();
        $one = ResourceReference::fromString('member:1');
        $two = ResourceReference::fromString('member:2');

        foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $id) {
            $store->add($this->copy($id, 'member:1', '2026-11-07 12:00:00', 'c3' === $id ? Source::Daily : Source::Gift), CollectionKey::fromString('key:'.$id));
        }

        $store->reassign('c4', $one, $two);
        $store->takeBack(CollectionKey::fromString('key:c1'), $one);
        $store->consume('c2', $one);
        $store->forget(Source::Daily, null);
        $store->eraseOwner($two);

        self::assertSame([['key' => 'key:c5', 'copy' => 'c5']], $store->claimsOf($one));
        self::assertTrue($store->add($this->copy('c6', 'member:1', '2026-11-08 12:00:00'), CollectionKey::fromString('key:c1')));
    }

    private function copy(string $id, string $owner, string $at, Source $source = Source::Gift, bool $tradable = true): Copy
    {
        return new Copy($id, 'pirate', ResourceReference::fromString($owner), $source, new DateTimeImmutable($at.' UTC'), $tradable);
    }
}

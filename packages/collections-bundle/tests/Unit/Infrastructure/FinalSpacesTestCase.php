<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Dice\DieChoice;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Pack\PackOpening;
use Tilttek\Collections\SetCompletion;
use Tilttek\Collections\Source;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalChoiceStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCopyStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalLootStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalOpeningStore;
use Tilttek\CollectionsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheCopiesOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalCopyStore($this->connection);
        $copy = new Copy('c1', 'pirate', self::member('ann'), Source::Loot, self::at());
        $key = CollectionKey::fromString('k1');
        self::assertTrue($store->add($copy, $key));

        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame([], $store->claimsOf(self::member('ann ')));
        self::assertFalse($store->reassign('c1', self::member('ann '), self::member('bob')));
        self::assertFalse($store->takeBack($key, self::member('ann ')));
        self::assertFalse($store->consume('c1', self::member('ann ')));
        self::assertSame(0, $store->eraseOwner(self::member('ann ')));

        self::assertEquals([$copy], $store->ofMember(self::member('ann')));
        self::assertSame([['key' => 'k1', 'copy' => 'c1']], $store->claimsOf(self::member('ann')));
        self::assertTrue($store->takeBack($key, self::member('ann')));
        self::assertTrue($store->add($copy, $key));
        self::assertTrue($store->consume('c1', self::member('ann')));
        self::assertTrue($store->add($copy, $key));
        self::assertTrue($store->reassign('c1', self::member('ann'), self::member('bob')));
        self::assertSame(1, $store->eraseOwner(self::member('bob')));
    }

    public function testTheSetsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalCompletionStore($this->connection);
        $completion = new SetCompletion('crew', self::member('ann'), self::at());
        self::assertTrue($store->add($completion));
        self::assertFalse($store->add($completion));

        self::assertSame([], $store->ofMember(self::member('ann ')));
        $this->assertRefused(static fn (): bool => $store->add(new SetCompletion('crew', self::member('ann '), self::at())));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals([$completion], $store->ofMember(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testAFoilSetKeptIsNotRefusedForThePlainSetOfAnother(): void
    {
        $store = new DbalCompletionStore($this->connection);
        self::assertTrue($store->add(new SetCompletion('crew', self::member('ann'), self::at())));
        $foil = new SetCompletion('crew', self::member('ann '), self::at(), true);
        self::assertTrue($store->add($foil));

        self::assertFalse($store->add($foil));
        $this->assertRefused(static fn (): bool => $store->add(new SetCompletion('crew', self::member('ann'), self::at(), true)));
    }

    public function testTheDiceOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalChoiceStore($this->connection);
        $choice = new DieChoice(self::member('ann'), 20, 'c1');
        $store->save($choice);
        $store->save($choice);

        self::assertNull($store->find(self::member('ann '), 20));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        $this->assertRefused(static fn () => $store->save(new DieChoice(self::member('ann '), 20, 'c2')));
        self::assertFalse($store->remove(self::member('ann '), 20));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals($choice, $store->find(self::member('ann'), 20));
        self::assertEquals([$choice], $store->ofMember(self::member('ann')));
        self::assertTrue($store->remove(self::member('ann'), 20));
        $store->save($choice);
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testThePacksOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalOpeningStore($this->connection);
        $opening = new PackOpening('k1', self::member('ann'), 'booster', str_repeat('ab', 16), str_repeat('c', 64), 'mine', ['pirate'], [], self::at());
        self::assertTrue($store->add($opening));

        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals([$opening], $store->ofMember(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheLootOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalLootStore($this->connection);
        $drop = new LootDrop('a1', self::member('ann'), '2026-11-12', 'quest.completed', 'pirate', str_repeat('a', 64), 'c1', self::at());
        self::assertTrue($store->add($drop));

        self::assertSame(0, $store->countOn(self::member('ann '), '2026-11-12'));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertSame(1, $store->countOn(self::member('ann'), '2026-11-12'));
        self::assertEquals([$drop], $store->ofMember(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (IdentifierTaken $identifierTaken) {
            self::assertStringContainsString('final spaces', $identifierTaken->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }
}

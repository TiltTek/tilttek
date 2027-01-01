<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Award;
use Tilttek\Badges\Contribution;
use Tilttek\Badges\Profile;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalAwardStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalGrantStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProfileStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProgressStore;
use Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken;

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

    public function testTheBadgesOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalAwardStore($this->connection);
        $award = new Award('first', self::member('ann'), 1, self::at(), 'cause');
        $other = new Award('first', self::member('ann '), 1, self::at(), 'cause');
        self::assertTrue($store->add($award));
        self::assertFalse($store->add($award));

        $this->assertRefused(static fn (): bool => $store->add($other));
        self::assertTrue($store->add(new Award('first', self::member('ann '), 2, self::at())));
        $store->remove(new Award('first', self::member('ann '), 2, self::at()));

        self::assertSame([], $store->of(self::member('ann ')));
        self::assertSame([], $store->undelivered(self::member('ann ')));
        $store->markDelivered($other);
        self::assertEquals([$award], $store->undelivered(self::member('ann')));
        self::assertFalse($store->withdraw($other));
        $store->remove($other);
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertEquals([$award], $store->of(self::member('ann')));
        self::assertTrue($store->withdraw($award));
        self::assertSame([], $store->withdrawn(self::member('ann ')));
        self::assertEquals([$award], $store->withdrawn(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
    }

    public function testTheConsentOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalGrantStore($this->connection);
        $store->grant(self::member('ann'), 'app', self::at());
        $store->grant(self::member('ann'), 'app', self::at());

        self::assertFalse($store->allows(self::member('ann '), 'app'));
        self::assertSame([], $store->clients(self::member('ann ')));
        self::assertSame([], $store->grants(self::member('ann ')));
        $this->assertRefused(static fn () => $store->grant(self::member('ann '), 'app', self::at()));
        self::assertFalse($store->withdraw(self::member('ann '), 'app'));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertTrue($store->allows(self::member('ann'), 'app'));
        self::assertSame(['app'], $store->clients(self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
        $store->grant(self::member('ann'), 'app', self::at());
        self::assertTrue($store->withdraw(self::member('ann'), 'app'));
    }

    public function testTheProfileOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalProfileStore($this->connection);
        $profile = new Profile(self::member('ann'), ['first']);
        $store->save($profile);
        $store->save($profile);

        self::assertEquals(new Profile(self::member('ann ')), $store->get(self::member('ann ')));
        $store->save(new Profile(self::member('ann ')));
        $this->assertRefused(static fn () => $store->save(new Profile(self::member('ann '), ['first'])));
        $this->assertRefused(static fn (): Profile => $store->update(self::member('ann '), static fn (Profile $other): Profile => $other->show('first')));
        self::assertTrue($store->update(self::member('ann '), static fn (Profile $other): Profile => $other->hide('first'))->isEmpty());
        self::assertFalse($store->erase(self::member('ann ')));
        self::assertEquals($profile, $store->get(self::member('ann')));
        self::assertTrue($store->erase(self::member('ann')));
    }

    public function testTheProgressOfAMemberIsNeverThatOfAnother(): void
    {
        $store = new DbalProgressStore($this->connection);
        $store->add(new Contribution('first', 'p', self::member('ann'), 'a1', 3, self::at()));

        self::assertSame(0, $store->count('first', 'p', self::member('ann ')));
        self::assertSame(0, $store->quantity('first', 'p', self::member('ann ')));
        self::assertSame([], $store->moments('first', 'p', self::member('ann ')));
        self::assertSame([], $store->ofMember(self::member('ann ')));
        self::assertCount(1, $store->ofMember(self::member('ann')));
        self::assertSame(0, $store->eraseMember(self::member('ann ')));

        self::assertSame(1, $store->count('first', 'p', self::member('ann')));
        self::assertSame(3, $store->quantity('first', 'p', self::member('ann')));
        self::assertEquals([self::at()], $store->moments('first', 'p', self::member('ann')));
        self::assertSame(1, $store->eraseMember(self::member('ann')));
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

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}

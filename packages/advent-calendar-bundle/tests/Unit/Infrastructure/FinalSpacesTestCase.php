<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendarBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\AdventCalendar\Exception\InvalidCalendar;
use Tilttek\AdventCalendar\Opening;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\DbalOpeningStore;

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

    public function testTheOpeningsOfAMemberAreNeverThoseOfAnother(): void
    {
        $store = new DbalOpeningStore($this->connection);
        $opening = new Opening('xmas', $this->member('ann'), 1, $this->at());
        self::assertTrue($store->add($opening));
        self::assertFalse($store->add($opening));

        try {
            $store->add(new Opening('xmas', $this->member('ann '), 1, $this->at()));
            self::fail('The second identifier is refused.');
        } catch (InvalidCalendar $invalidCalendar) {
            self::assertStringContainsString('final spaces', $invalidCalendar->getMessage());
        }

        self::assertTrue($store->add(new Opening('xmas', $this->member('ann '), 2, $this->at())));
        self::assertSame(1, $store->eraseMember($this->member('ann ')));
        self::assertNull($store->find('xmas', $this->member('ann '), 1));
        self::assertSame([], $store->undelivered($this->member('ann ')));
        self::assertSame([], $store->openingsOf('xmas', $this->member('ann ')));
        self::assertSame([], $store->ofMember($this->member('ann ')));
        $store->markDelivered(new Opening('xmas', $this->member('ann '), 1, $this->at()));

        self::assertEquals($opening, $store->find('xmas', $this->member('ann'), 1));
        self::assertEquals([$opening], $store->undelivered($this->member('ann')));
        self::assertEquals([$opening], $store->openingsOf('xmas', $this->member('ann')));
        self::assertEquals([$opening], $store->ofMember($this->member('ann')));
        $store->markDelivered($opening);
        self::assertSame([], $store->undelivered($this->member('ann')));
        self::assertSame(1, $store->eraseMember($this->member('ann')));
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}

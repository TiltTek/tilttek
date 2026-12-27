<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\IdempotencyKey;
use Tilttek\Activity\Totals;
use Tilttek\Activity\Verb;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;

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

    public function testTheActivityOfAMemberIsNeverThatOfAnother(): void
    {
        $log = new DbalActivityLog($this->connection, new MockClock('2026-11-12 21:00:00 UTC'));
        $log->append(new Activity(IdempotencyKey::fromString('a1'), $this->member('ann'), Verb::fromString('quest.completed'), $this->at(), quantity: 3), $this->at());
        $log->append(new Activity(IdempotencyKey::fromString('a2'), $this->member('bob'), Verb::fromString('friend.invited'), $this->at(), $this->member('ann')), $this->at());

        foreach ([Filter::all()->member($this->member('ann ')), Filter::all()->object($this->member('ann '))] as $filter) {
            self::assertSame([], $log->read(0, 10, $filter));
            self::assertEquals(new Totals(), $log->totals($filter));
            self::assertNull($log->highestQuantity($filter));
        }

        $erasure = $log->eraseMember($this->member('ann '));
        self::assertSame([0, 0], array_values((array) $erasure));

        foreach ([[Filter::all()->member($this->member('ann')), 'a1'], [Filter::all()->object($this->member('ann')), 'a2']] as [$filter, $key]) {
            self::assertSame([$key], array_map(static fn (Entry $entry): string => $entry->activity->key->value, $log->read(0, 10, $filter)));
        }

        self::assertSame([1, 1], array_values((array) $log->eraseMember($this->member('ann'))));
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}

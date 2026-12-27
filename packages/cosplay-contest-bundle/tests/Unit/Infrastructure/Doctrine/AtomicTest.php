<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(Atomic::class)]
final class AtomicTest extends TestCase
{
    public function testAWorkAloneIsKeptWholeOrNotAtAll(): void
    {
        $connection = Database::sqlite();

        self::assertSame('done', Atomic::run($connection, static function () use ($connection): string {
            self::keep($connection, 'ada');

            return 'done';
        }));

        try {
            Atomic::run($connection, static function () use ($connection): never {
                self::keep($connection, 'bob');

                throw new RuntimeException('Down.');
            });
        } catch (RuntimeException) {
            self::assertSame(['ada'], $this->members($connection));
        }

        self::assertFalse($connection->isTransactionActive());
    }

    public function testAWorkThatFailsInATransactionUndoesOnlyItself(): void
    {
        $connection = Database::sqlite();
        $connection->beginTransaction();
        self::keep($connection, 'ada');

        self::assertSame(1, Atomic::run($connection, static fn (): int => self::keep($connection, 'cleo')));

        try {
            Atomic::run($connection, static function () use ($connection): never {
                self::keep($connection, 'bob');

                throw new RuntimeException('Down.');
            });
        } catch (RuntimeException) {
            self::assertFalse($connection->isRollbackOnly());
        }

        self::assertSame(1, $connection->getTransactionNestingLevel());
        $connection->commit();

        self::assertSame(['ada', 'cleo'], $this->members($connection));
    }

    public function testADeadlockMarksTheTransactionOfTheApplicationAsLost(): void
    {
        $connection = Database::sqlite();
        $connection->beginTransaction();

        $deadlock = new DeadlockException(new DriverFailure(), null);

        try {
            Atomic::run($connection, static fn (): never => throw $deadlock);
        } catch (DeadlockException $deadlockException) {
            self::assertSame([$deadlock, true], [$deadlockException, $connection->isRollbackOnly()]);
        }

        // A work inside another one lets the exception through as well, the transaction being lost.
        try {
            Atomic::run($connection, static fn (): mixed => Atomic::run($connection, static fn (): never => throw new RuntimeException('Down.')));
        } catch (RuntimeException) {
            self::assertTrue($connection->isRollbackOnly());
        }

        $connection->rollBack();
    }

    private static function keep(Connection $connection, string $member): int
    {
        return (int) $connection->insert(ContestRecord::TABLE, ['id' => $member, 'name' => 'Gala', 'opens_at' => '2026-04-01 00:00:00', 'closes_at' => '2026-06-01 00:00:00', 'entries_per_person' => 1, 'changeover_seconds' => 0, 'published' => 0, 'best_in_show' => 0, 'order_published' => 0, 'revision' => 1]);
    }

    /**
     * @return list<mixed>
     */
    private function members(Connection $connection): array
    {
        return $connection->fetchFirstColumn('SELECT id FROM '.ContestRecord::TABLE.' ORDER BY id');
    }

    public function testAWorkInsideAnotherHasASavepointOfItsOwn(): void
    {
        $connection = RivalConnection::sqlite();
        $connection->beginTransaction();
        Atomic::run($connection, static fn (): mixed => Atomic::run($connection, static fn (): int => self::keep($connection, 'ada')));

        self::assertCount(2, array_unique($connection->set));
        // Released once done, the inner one first: a long transaction does not pile them up.
        self::assertSame(array_reverse($connection->set), $connection->released);

        foreach ($connection->set as $savepoint) {
            self::assertMatchesRegularExpression('/^tilttek_cosplay_contest_[0-9a-f]{8}$/D', $savepoint);
        }

        $connection->commit();
    }
}

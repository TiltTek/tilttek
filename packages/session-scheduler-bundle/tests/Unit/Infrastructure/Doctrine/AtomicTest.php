<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Database;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(Atomic::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[CoversClass(DbalSessionStore::class)]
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
            new DbalUnitOfWork($connection)->run(static fn (): never => throw $deadlock);
        } catch (DeadlockException $deadlockException) {
            self::assertSame([$deadlock, true], [$deadlockException, $connection->isRollbackOnly()]);
        }

        // A work inside another one lets the exception through as well, the transaction being lost.
        try {
            Atomic::run($connection, static fn (): mixed => new DbalUnitOfWork($connection)->run(static fn (): never => throw new RuntimeException('Down.')));
        } catch (RuntimeException) {
            self::assertTrue($connection->isRollbackOnly());
        }

        $connection->rollBack();
    }

    public function testADeadlockAloneIsAConflict(): void
    {
        $connection = Database::sqlite();

        foreach ([DeadlockException::class, LockWaitTimeoutException::class] as $class) {
            try {
                new DbalUnitOfWork($connection)->run(static fn (): never => throw new $class(new DriverFailure(), null));
            } catch (ScheduleConflict $conflict) {
                self::assertStringStartsWith('The schedule changed', $conflict->getMessage());
            }
        }

        self::assertFalse($connection->isTransactionActive());
        self::assertSame(5, new DbalUnitOfWork($connection)->run(static fn (): int => 5));
    }

    public function testALockHeldTooLongInATransactionOfTheApplicationGoesThrough(): void
    {
        $connection = Database::sqlite();
        $connection->beginTransaction();

        $this->expectException(LockWaitTimeoutException::class);

        new DbalUnitOfWork($connection)->run(static fn (): never => throw new LockWaitTimeoutException(new DriverFailure(), null));
    }

    private static function keep(Connection $connection, string $member): int
    {
        return (int) $connection->insert(FeedRecord::TABLE, ['member' => $member, 'digest' => $member, 'created_at' => '2027-01-01 00:00:00']);
    }

    /**
     * @return list<mixed>
     */
    private function members(Connection $connection): array
    {
        return $connection->fetchFirstColumn('SELECT member FROM '.FeedRecord::TABLE.' ORDER BY member');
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
            self::assertMatchesRegularExpression('/^tilttek_session_scheduler_[0-9a-f]{8}$/D', $savepoint);
        }

        $connection->commit();
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\RivalConnection;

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
        return (int) $connection->insert(NightRecord::TABLE, ['id' => $member, 'starts_at' => '2027-03-20 19:00:00', 'ends_at' => '2027-03-20 22:00:00', 'venue' => 'club', 'host' => 'hal', 'status' => 'draft', 'version' => 1]);
    }

    /**
     * @return list<mixed>
     */
    private function members(Connection $connection): array
    {
        return $connection->fetchFirstColumn('SELECT id FROM '.NightRecord::TABLE.' ORDER BY id');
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
            self::assertMatchesRegularExpression('/^tilttek_game_night_[0-9a-f]{8}$/D', $savepoint);
        }

        $connection->commit();
    }
}

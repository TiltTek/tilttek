<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\Places;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;

#[CoversClass(Places::class)]
final class PlacesTest extends TestCase
{
    private Connection $connection;

    private int $attempts = 0;

    protected function setUp(): void
    {
        $this->connection = Database::connection();
        $this->insert($this->connection, 'member:bo', 1);
    }

    public function testAWriteWhosePlaceWasTakenIsDoneAgain(): void
    {
        Places::write($this->connection, $this->takenUntil(3));

        self::assertSame(3, $this->attempts);
        self::assertSame(['member:ana', 'member:bo'], $this->connection->fetchFirstColumn('SELECT participant FROM '.TableSafetyTables::FEEDBACK.' ORDER BY participant'));
    }

    public function testAWriteTheDatabaseGaveUpIsDoneAgain(): void
    {
        Places::write($this->connection, function (Connection $connection): void {
            if (++$this->attempts < 2) {
                throw new class('Deadlock found') extends RuntimeException implements RetryableException {};
            }

            $this->insert($connection, 'member:ana', 2);
        });

        self::assertSame(2, $this->attempts);
    }

    public function testAWriteIsGivenUpAfterTenAttempts(): void
    {
        try {
            Places::write($this->connection, $this->takenUntil(11));
            self::fail('The write is given up.');
        } catch (UniqueConstraintViolationException) {
            self::assertSame(10, $this->attempts);
            self::assertFalse($this->connection->isTransactionActive());
        }
    }

    public function testAWriteInATransactionOfTheApplicationIsNotDoneAgain(): void
    {
        $this->connection->beginTransaction();

        try {
            Places::write($this->connection, $this->takenUntil(2));
            self::fail('The application is told.');
        } catch (UniqueConstraintViolationException) {
            self::assertSame(1, $this->attempts);
        }
    }

    /**
     * A write that gives the place another one took, until an attempt.
     *
     * @return Closure(Connection): void
     */
    private function takenUntil(int $attempt): Closure
    {
        return function (Connection $connection) use ($attempt): void {
            ++$this->attempts;
            $this->insert($connection, 'member:ana', $this->attempts < $attempt ? 1 : 2);
        };
    }

    private function insert(Connection $connection, string $participant, int $place): void
    {
        $connection->insert(TableSafetyTables::FEEDBACK, ['table_ref' => 'table:7', 'session' => 's1', 'participant' => $participant, 'feedback' => '{}', 'first_given_at' => '2026-11-12 20:00:00', 'given_at' => '2026-11-12 20:00:00', 'place' => $place]);
    }
}

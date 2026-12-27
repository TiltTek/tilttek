<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\RegistrationStatus;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Application\NightQueryKind;
use Tilttek\GameNightBundle\Domain\Model\CandidateRecord;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\DbalNightStore;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Rows;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(Atomic::class)]
#[CoversClass(CandidateRecord::class)]
#[CoversClass(DbalNightStore::class)]
#[CoversClass(NightQuery::class)]
#[CoversClass(NightQueryKind::class)]
#[CoversClass(NightRecord::class)]
#[CoversClass(RegistrationRecord::class)]
#[CoversClass(Rows::class)]
#[CoversClass(TableRecord::class)]
final class DbalNightStoreTest extends NightCatalogTestCase
{
    private ?Connection $connection = null;

    #[Override]
    protected function connection(): Connection
    {
        return $this->connection ??= Database::sqlite();
    }

    public function testANightIsNeverAMixOfTwoVersions(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        $read = $store->save(self::night(registrations: ['ada']));
        $rival = $read;

        foreach ([TableRecord::TABLE, CandidateRecord::TABLE, RegistrationRecord::TABLE, 'SELECT seq, version'] as $statement) {
            $next = null;
            $connection->reads = static function (string $sql) use ($connection, $store, $statement, &$next): void {
                if (str_contains($sql, $statement)) {
                    $connection->reads = null;
                    $night = $store->night('one');
                    $next = $store->save($night->registered('member-'.$night->version));
                }
            };

            $read = $store->night('one');
            self::assertInstanceOf(GameNight::class, $next);
            self::assertSame(self::values($next), self::values($read), $statement);
            self::assertCount($read->version, $read->registrations);
        }

        self::assertGreaterThan($rival->version, $read->version);
    }

    public function testAReadingAsksForTheNightsOfItsPageOnlyInTheirOrder(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        self::assertSame([[], []], [$store->page(NightQuery::all(), 0, 5), $connection->read]);

        $store->save(self::night());
        $before = \count($connection->read);
        $store->night('one');
        $parts = array_filter(\array_slice($connection->read, $before), static fn (string $sql): bool => str_ends_with($sql, ' WHERE night IN (?) ORDER BY night, position'));
        self::assertSame([1, 2, 3], array_keys($parts));
    }

    public function testAnIdentifierWithANullCharacterNeverReachesTheServer(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('fetchOne');
        $this->expectException(NightNotFound::class);

        new DbalNightStore($connection)->night("one\0");
    }

    public function testANightThatChangesUnderEachReadingIsAConflict(): void
    {
        foreach ([4 => true, 5 => false] as $changes => $found) {
            $connection = RivalConnection::sqlite();
            $store = new DbalNightStore($connection);
            $store->save(self::night());
            $store->save(self::night('two', '2027-03-21 19:00 UTC'));
            $left = $changes;
            $connection->reads = static function (string $sql) use ($connection, &$left): void {
                if ($left > 0 && str_contains($sql, 'SELECT seq, version')) {
                    --$left;
                    $connection->executeStatement('UPDATE '.NightRecord::TABLE.' SET version = version + 1 WHERE id = ?', ['one']);
                }
            };

            try {
                self::assertCount(2, $store->page(NightQuery::all(), 0, 5));
                self::assertTrue($found);
            } catch (NightConflict $conflict) {
                self::assertFalse($found);
                self::assertStringContainsString('one, two', $conflict->getMessage());
            }

            self::assertSame(0, $left);
        }
    }

    public function testANightRemovedUnderItsReadingIsNotFound(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        $store->save(self::night('two', '2027-03-21 19:00 UTC'));

        foreach ([NightRecord::TABLE, TableRecord::TABLE] as $statement) {
            $store->save(self::night());
            $remove = static function (string $sql) use ($connection, $statement): void {
                if (str_contains($sql, 'FROM '.$statement)) {
                    $connection->reads = null;
                    $connection->executeStatement('DELETE FROM '.NightRecord::TABLE." WHERE id = 'one'");
                }
            };
            $connection->reads = $remove;

            try {
                $store->night('one');
                self::fail('The night is gone.');
            } catch (NightNotFound $notFound) {
                self::assertEquals(NightNotFound::withId('one'), $notFound);
            }

            $store->save(self::night());
            $connection->reads = $remove;
            self::assertSame(['two'], $this->ids($store, NightQuery::all()));
        }
    }

    public function testOnlyWhatChangedIsWritten(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        $night = $store->save(self::full());
        self::assertSame([NightRecord::TABLE, TableRecord::TABLE, TableRecord::TABLE, TableRecord::TABLE, CandidateRecord::TABLE, CandidateRecord::TABLE, CandidateRecord::TABLE, RegistrationRecord::TABLE, RegistrationRecord::TABLE, RegistrationRecord::TABLE], $connection->written);

        $connection->written = [];
        $night = $store->save($night);
        self::assertSame([NightRecord::TABLE], $connection->written);

        // One leaves and the next is served: the row removed, and the one that changed.
        $connection->written = [];
        $night = $store->save($night->withdrawn('bob'));
        self::assertSame([NightRecord::TABLE, RegistrationRecord::TABLE, RegistrationRecord::TABLE], $connection->written);

        $connection->written = [];
        $store->save($night->registered('dan'));
        self::assertSame([NightRecord::TABLE, RegistrationRecord::TABLE], $connection->written);
        self::assertSame([2, 3, 4], array_map(Rows::integer(...), $connection->fetchFirstColumn('SELECT position FROM '.RegistrationRecord::TABLE.' ORDER BY position')));
    }

    /**
     * @return iterable<string, array{class-string<DeadlockException>|class-string<ForeignKeyConstraintViolationException>|class-string<LockWaitTimeoutException>}>
     */
    public static function failures(): iterable
    {
        yield 'a deadlock' => [DeadlockException::class];
        yield 'a lock held too long' => [LockWaitTimeoutException::class];
        yield 'the night removed' => [ForeignKeyConstraintViolationException::class];
    }

    /**
     * @param class-string<DeadlockException>|class-string<ForeignKeyConstraintViolationException>|class-string<LockWaitTimeoutException> $class
     */
    #[DataProvider('failures')]
    public function testAFailureThatMayPassIsAConflict(string $class): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        $night = $store->save(self::full());
        $connection->failure = new $class(new DriverFailure(), null);

        self::assertConflict(static fn (): GameNight => $store->save($night));
        self::assertConflict(static function () use ($store, $night): void {
            $store->delete($night);
        });
        self::assertFalse($connection->isTransactionActive());

        $connection->failure = null;
        self::assertSame(self::values($night), self::values($store->night('one')));
    }

    /**
     * The next attempt would write outside any transaction: the application starts its own over.
     */
    public function testInATransactionOfTheApplicationOnlyADeadlockGoesThrough(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalNightStore($connection);
        $night = $store->save(self::full());
        $connection->beginTransaction();

        foreach ([LockWaitTimeoutException::class, DeadlockException::class] as $class) {
            $connection->failure = new $class(new DriverFailure(), null);
            $failure = $connection->failure;
            foreach ([static fn (): GameNight => $store->save($night), static function () use ($store, $night): void {
                $store->delete($night);
            }] as $write) {
                try {
                    $write();
                    self::fail('The server refuses.');
                } catch (NightConflict|DeadlockException $refused) {
                    self::assertSame(DeadlockException::class === $class ? $failure : NightConflict::class, $refused instanceof NightConflict ? $refused::class : $refused);
                }
            }
        }

        self::assertTrue($connection->isRollbackOnly());
        $connection->rollBack();
    }

    public function testAMomentIsKeptInUtcWhateverTheZoneOfTheServer(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');

        try {
            $store = $this->store();
            $store->save(self::night(at: '2027-03-20 19:00'));

            self::assertSame(['2027-03-20 23:00:00', '2027-03-21 02:00:00'], $this->connection()->fetchNumeric('SELECT starts_at, ends_at FROM '.NightRecord::TABLE));
            self::assertSame('2027-03-20T23:00:00+00:00', $store->night('one')->startsAt->format('c'));
            self::assertSame([['one'], []], [$this->ids($store, NightQuery::upcoming(new DateTimeImmutable('2027-03-20 21:59'))), $this->ids($store, NightQuery::upcoming(new DateTimeImmutable('2027-03-20 22:00')))]);
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testTheRowsGoWithTheirNightWithoutForeignKeys(): void
    {
        $this->connection()->executeStatement('PRAGMA foreign_keys = OFF');
        $this->testARemovedNightLeavesNoRowAndItsIdentifierFree();
    }

    public function testTheEntitiesReadTheRows(): void
    {
        $this->store()->save(self::full());
        $manager = Database::manager($this->connection());
        $registration = $manager->getRepository(RegistrationRecord::class)->findOneBy(['member' => 'bob']);
        $table = $manager->getRepository(TableRecord::class)->findOneBy(['tableId' => 'first']);
        $candidate = $manager->getRepository(CandidateRecord::class)->findOneBy(['game' => 'azul']);

        self::assertSame([1, true, RegistrationStatus::Confirmed, 'first', 'azul'], [$registration?->position, $registration?->guest, $registration?->status, $registration?->tableId, $registration?->vote]);
        self::assertSame(['one', 'club', 'hal', NightStatus::Published, 1], [$registration?->night->id, $registration?->night->venue, $registration?->night->host, $registration?->night->status, $registration?->night->version]);
        self::assertSame([$registration?->night, 0, 4, 'game@2', 'ada'], [$table?->night, $table?->position, $table?->seats, $table?->game, $table?->leader]);
        self::assertSame([$registration?->night->seq, 1], [$candidate?->night->seq, $candidate?->position]);
        self::assertSame([$registration?->night->startsAt->format('H:i:s'), $registration?->night->endsAt->format('H:i:s')], ['03:30:15', '06:30:45']);
    }
}

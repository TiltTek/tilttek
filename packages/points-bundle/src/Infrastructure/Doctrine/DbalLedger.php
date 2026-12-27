<?php

declare(strict_types=1);

namespace Tilttek\PointsBundle\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\Types;
use JsonException;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Points\Account;
use Tilttek\Points\AccountType;
use Tilttek\Points\Erasure;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\Exception\MovementConflict;
use Tilttek\Points\Ledger\Ledger;
use Tilttek\Points\Ledger\Reading;
use Tilttek\Points\LedgerEntry;
use Tilttek\Points\LotsCheckpoint;
use Tilttek\Points\Movement;
use Tilttek\Points\MovementKey;
use Tilttek\Points\MovementKind;
use Tilttek\Points\Recorded;
use UnexpectedValueException;

/**
 * The ledger in `tilttek_points_movement`, through a DBAL connection.
 *
 * A movement is inserted by a statement that writes nothing when its key is already there — written earlier, or by
 * another process at the same moment —, without aborting the surrounding transaction: `ON CONFLICT DO NOTHING` on
 * PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR IGNORE` on SQLite; elsewhere, a plain insert, whose
 * unique violation, when another process wrote the same key in between, reaches the caller. The movement is then read
 * back, so the caller gets the row the database kept, and whether this call wrote it.
 *
 * A covered movement runs in a transaction that first updates the paying account's row of `tilttek_points_lock`,
 * which holds the row's write lock — or SQLite's lock of the whole database — until the transaction ends, before it
 * reads anything: two payments from the same account check the balance one after the other, and the second one reads
 * the movements the first one committed. On MySQL and MariaDB, the transaction runs at READ COMMITTED, so that its
 * reads are not held to a snapshot older than the lock; inside a transaction the caller opened, whose snapshot may be
 * older, the movement and the balance are read with `LOCK IN SHARE MODE`. A movement appended after a position — an
 * expiry — takes the same lock, then checks that the account has no newer entry. Dates are written in UTC, to the
 * second.
 *
 * The checkpoints of the members' lots are kept in `tilttek_points_lots`, as JSON, one row per account and currency.
 */
final readonly class DbalLedger implements Ledger
{
    private const string INSERTED = 'movement_key, kind, currency, debit, credit, amount, occurred_at, recorded_at, cause, reverses';

    private const string COLUMNS = 'position, '.self::INSERTED;

    /** MySQL's `utf8mb4_bin` ignores the spaces that end a text: without the lengths, `member:ann ` would equal `member:ann`. */
    private const string CREDIT = '(credit = ? AND LENGTH(credit) = LENGTH(?))';

    private const string DEBIT = '(debit = ? AND LENGTH(debit) = LENGTH(?))';

    private const string ACCOUNT = 'account = ? AND LENGTH(account) = LENGTH(?)';

    private const string BALANCE = 'SELECT COALESCE(SUM(CASE WHEN '.self::CREDIT.' THEN amount ELSE 0 - amount END), 0) FROM '.PointsTables::MOVEMENTS.' WHERE currency = ? AND ('.self::CREDIT.' OR '.self::DEBIT.')';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function append(Movement $movement, DateTimeImmutable $at): Recorded
    {
        return $this->write($movement, $at, '');
    }

    #[Override]
    public function appendCovered(Movement $movement, DateTimeImmutable $at): Recorded
    {
        return $this->locked($movement, function (Connection $connection, string $lock) use ($movement, $at): Recorded {
            if ($this->read($movement->key, $lock) instanceof LedgerEntry) {
                return $this->write($movement, $at, $lock);
            }

            $balance = $this->integer($connection->fetchOne(self::BALANCE.$lock, $this->balanceParameters($movement->debit, $movement->currency)));

            if ($balance < $movement->amount) {
                throw InsufficientPoints::in($movement->debit, $movement->currency, $balance, $movement->amount);
            }

            return $this->write($movement, $at, $lock);
        });
    }

    #[Override]
    public function appendAfter(Movement $movement, DateTimeImmutable $at, int $after): ?Recorded
    {
        return $this->locked($movement, function (Connection $connection, string $lock) use ($movement, $at, $after): ?Recorded {
            if ($this->read($movement->key, $lock) instanceof LedgerEntry) {
                return $this->write($movement, $at, $lock);
            }

            $account = $movement->debit->toString();
            $newer = $connection->fetchOne(
                \sprintf('SELECT COUNT(*) FROM %s WHERE position > ? AND currency = ? AND (%s OR %s)', PointsTables::MOVEMENTS, self::CREDIT, self::DEBIT).$lock,
                [$after, $movement->currency, $account, $account, $account, $account],
            );

            return 0 === $this->integer($newer) ? $this->write($movement, $at, $lock) : null;
        });
    }

    #[Override]
    public function find(MovementKey $key): ?LedgerEntry
    {
        return $this->read($key, '');
    }

    #[Override]
    public function causedBy(string $cause): array
    {
        return $this->entries(\sprintf('SELECT %s FROM %s WHERE cause = ? ORDER BY position', self::COLUMNS, PointsTables::MOVEMENTS), [$cause]);
    }

    #[Override]
    public function balance(Account $account, string $currency): int
    {
        return $this->integer($this->connection->fetchOne(self::BALANCE, $this->balanceParameters($account, $currency)));
    }

    #[Override]
    public function held(Account $account, string $currency): int
    {
        $table = PointsTables::MOVEMENTS;

        // Each hold has an account of its own, which its `Held` movement funds: its balance is what is left of it.
        return $this->integer($this->connection->fetchOne(
            \sprintf('SELECT COALESCE(SUM(CASE WHEN m.credit = h.credit THEN m.amount ELSE 0 - m.amount END), 0) FROM %s h INNER JOIN %s m ON m.currency = h.currency AND (m.credit = h.credit OR m.debit = h.credit) WHERE h.kind = ? AND h.debit = ? AND LENGTH(h.debit) = LENGTH(?) AND h.currency = ?', $table, $table),
            [MovementKind::Held->value, $account->toString(), $account->toString(), $currency],
        ));
    }

    #[Override]
    public function net(Account $to, Account $from, string $currency, ?DateTimeImmutable $since = null, ?DateTimeImmutable $until = null): int
    {
        $query = $this->connection->createQueryBuilder();
        $credited = \sprintf('(credit = %1$s AND LENGTH(credit) = LENGTH(%1$s))', $query->createNamedParameter($to->toString()));
        $query->select(\sprintf('COALESCE(SUM(CASE WHEN %s THEN amount ELSE 0 - amount END), 0)', $credited))
            ->from(PointsTables::MOVEMENTS)
            ->where('currency = '.$query->createNamedParameter($currency))
            ->andWhere(\sprintf(
                '((%1$s AND debit = %3$s AND LENGTH(debit) = LENGTH(%3$s)) OR (debit = %2$s AND LENGTH(debit) = LENGTH(%2$s) AND credit = %3$s AND LENGTH(credit) = LENGTH(%3$s)))',
                $credited,
                $query->createNamedParameter($to->toString()),
                $query->createNamedParameter($from->toString()),
            ));

        if ($since instanceof DateTimeImmutable) {
            $query->andWhere('occurred_at >= '.$query->createNamedParameter($this->utc($since), Types::DATETIME_IMMUTABLE));
        }

        if ($until instanceof DateTimeImmutable) {
            $query->andWhere('occurred_at < '.$query->createNamedParameter($this->utc($until), Types::DATETIME_IMMUTABLE));
        }

        return $this->integer($query->fetchOne());
    }

    #[Override]
    public function statement(Account $account, ?string $currency, int $after, int $limit): array
    {
        Reading::check($after, $limit);

        $query = $this->connection->createQueryBuilder()
            ->select(self::COLUMNS)
            ->from(PointsTables::MOVEMENTS)
            ->orderBy('position')
            ->setMaxResults($limit);
        $query->where('position > '.$query->createNamedParameter($after, ParameterType::INTEGER))
            ->andWhere(\sprintf('((credit = %1$s AND LENGTH(credit) = LENGTH(%1$s)) OR (debit = %1$s AND LENGTH(debit) = LENGTH(%1$s)))', $query->createNamedParameter($account->toString())));

        if (null !== $currency) {
            $query->andWhere('currency = '.$query->createNamedParameter($currency));
        }

        $entries = [];

        foreach ($query->fetchAllAssociative() as $row) {
            $entries[] = $this->hydrate($row);
        }

        return $entries;
    }

    #[Override]
    public function membersCreditedBefore(string $currency, DateTimeImmutable $cutoff): array
    {
        $accounts = $this->connection->fetchFirstColumn(
            \sprintf("SELECT DISTINCT credit, LENGTH(credit) FROM %s WHERE currency = ? AND credit LIKE '%s:%%' AND occurred_at <= ? ORDER BY credit", PointsTables::MOVEMENTS, AccountType::Member->value),
            [$currency, $this->utc($cutoff)],
            [ParameterType::STRING, Types::DATETIME_IMMUTABLE],
        );

        return array_map(fn (mixed $account): Account => Account::fromString($this->text($account)), $accounts);
    }

    #[Override]
    public function keptLots(Account $account, string $currency): ?LotsCheckpoint
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT position, lots FROM %s WHERE %s AND currency = ?', PointsTables::LOTS, self::ACCOUNT), [$account->toString(), $account->toString(), $currency]);

        if (false === $row) {
            return null;
        }

        try {
            $lots = json_decode($this->text($row['lots']), true, 8, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UnexpectedValueException(\sprintf('The lots of "%s" in %s are not JSON.', $account->toString(), $currency));
        }

        if (!\is_array($lots)) {
            throw new UnexpectedValueException(\sprintf('The lots of "%s" in %s are not a JSON object.', $account->toString(), $currency));
        }

        return LotsCheckpoint::fromArray($account, $currency, $this->integer($row['position']), $lots);
    }

    #[Override]
    public function keepLots(LotsCheckpoint $checkpoint): void
    {
        $account = $checkpoint->account->toString();
        $lots = json_encode($checkpoint->toArray(), \JSON_THROW_ON_ERROR);

        try {
            $this->connection->executeStatement(
                self::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (account, currency, position, lots) VALUES (?, ?, ?, ?)', PointsTables::LOTS), 'account, currency'),
                [$account, $checkpoint->currency, $checkpoint->position, $lots],
            );
        } catch (UniqueConstraintViolationException) {
            // The row is there already, kept by an earlier expiry or by another process at the same moment.
        }

        // An account that differs from another's by final spaces only finds the row taken, and keeps none: its lots are
        // counted from its movements each time.
        $this->connection->executeStatement(
            \sprintf('UPDATE %s SET position = ?, lots = ? WHERE %s AND currency = ? AND position < ?', PointsTables::LOTS, self::ACCOUNT),
            [$checkpoint->position, $lots, $account, $account, $checkpoint->currency, $checkpoint->position],
        );
    }

    #[Override]
    public function forgetDerived(?DateTimeImmutable $since): int
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s', PointsTables::LOTS));
        $kinds = array_map(static fn (MovementKind $kind): string => $kind->value, MovementKind::derived());
        $sql = \sprintf('DELETE FROM %s WHERE kind IN (?)', PointsTables::MOVEMENTS);

        if (!$since instanceof DateTimeImmutable) {
            return $this->integer($this->connection->executeStatement($sql, [$kinds], [ArrayParameterType::STRING]));
        }

        return $this->integer($this->connection->executeStatement($sql.' AND occurred_at >= ?', [$kinds, $this->utc($since)], [ArrayParameterType::STRING, Types::DATETIME_IMMUTABLE]));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): Erasure
    {
        $account = Account::member($member)->toString();
        $members = AccountType::Member->value.':%';
        $holds = AccountType::Hold->value.':%';
        $erased = Account::erased()->toString();
        $table = PointsTables::MOVEMENTS;

        return $this->connection->transactional(function (Connection $connection) use ($account, $members, $holds, $erased, $table): Erasure {
            // The credits go first, while the movements that funded the member's own holds are there to tell those holds
            // from the holds of others: deleting a payout of the latter would give its points back to the hold. MySQL
            // reads the table it deletes from only through a derived table, which DISTINCT keeps it from merging.
            $deleted = $this->integer($connection->executeStatement(
                \sprintf(
                    'DELETE FROM %1$s WHERE %2$s AND debit NOT LIKE ? AND (debit NOT LIKE ? OR debit IN (SELECT own.credit FROM (SELECT DISTINCT credit FROM %1$s WHERE %3$s AND kind = ?) own))',
                    $table,
                    self::CREDIT,
                    self::DEBIT,
                ),
                [$account, $account, $members, $holds, $account, $account, MovementKind::Held->value],
            )) + $this->integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND credit NOT LIKE ?', $table, self::DEBIT), [$account, $account, $members]));
            $connection->executeStatement(\sprintf('UPDATE %s SET cause = NULL WHERE %s AND debit LIKE ?', $table, self::CREDIT), [$account, $account, $holds]);
            $detached = $this->integer($connection->executeStatement(\sprintf('UPDATE %s SET debit = ? WHERE %s', $table, self::DEBIT), [$erased, $account, $account]))
                + $this->integer($connection->executeStatement(\sprintf('UPDATE %s SET credit = ? WHERE %s', $table, self::CREDIT), [$erased, $account, $account]));
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', PointsTables::LOCKS, self::ACCOUNT), [$account, $account]);
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', PointsTables::LOTS, self::ACCOUNT), [$account, $account]);

            return new Erasure($deleted, $detached);
        });
    }

    /**
     * The insertion of a movement that writes nothing when its key is already there, on this platform; a plain
     * insertion where the platform has no such statement.
     */
    public static function insertion(AbstractPlatform $platform): string
    {
        return self::ignoring($platform, \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', PointsTables::MOVEMENTS, self::INSERTED), 'movement_key');
    }

    /**
     * The insertion of an account's lock row that writes nothing when the row is already there.
     */
    public static function lockInsertion(AbstractPlatform $platform): string
    {
        return self::ignoring($platform, \sprintf('INTO %s (account, currency, payments) VALUES (?, ?, 0)', PointsTables::LOCKS), 'account, currency');
    }

    private static function ignoring(AbstractPlatform $platform, string $into, string $unique): string
    {
        return match (true) {
            $platform instanceof PostgreSQLPlatform => 'INSERT '.$into.' ON CONFLICT ('.$unique.') DO NOTHING',
            $platform instanceof AbstractMySQLPlatform => 'INSERT IGNORE '.$into,
            $platform instanceof SQLitePlatform => 'INSERT OR IGNORE '.$into,
            default => 'INSERT '.$into,
        };
    }

    /**
     * Runs the steps in a transaction that first updates the debited account's row of `tilttek_points_lock`, holding
     * its lock until the transaction ends, and gives them the locking clause their reads take.
     *
     * @template T
     *
     * @param Closure(Connection, string): T $steps
     *
     * @return T
     */
    private function locked(Movement $movement, Closure $steps): mixed
    {
        $platform = $this->connection->getDatabasePlatform();
        $mysql = $platform instanceof AbstractMySQLPlatform;
        // Inside a transaction the caller opened, whose snapshot may predate the lock, MySQL reads through locks.
        $current = $mysql && $this->connection->isTransactionActive();

        if ($mysql && !$current) {
            $this->connection->executeStatement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }

        return $this->connection->transactional(function (Connection $connection) use ($movement, $platform, $current, $steps): mixed {
            $account = $movement->debit->toString();
            $connection->executeStatement(self::lockInsertion($platform), [$account, $movement->currency]);
            // Without the lengths: two accounts that differ by final spaces only wait for one lock, which holds nothing else.
            $locked = $connection->executeStatement(\sprintf('UPDATE %s SET payments = payments + 1 WHERE account = ? AND currency = ?', PointsTables::LOCKS), [$account, $movement->currency]);

            if (1 !== $this->integer($locked)) {
                throw new LogicException(\sprintf('The lock row of "%s" in %s is neither written nor found.', $account, $movement->currency));
            }

            return $steps($connection, $current ? ' LOCK IN SHARE MODE' : '');
        });
    }

    /**
     * Writes a movement unless its key is already there, reading with the given locking clause.
     */
    private function write(Movement $movement, DateTimeImmutable $at, string $lock): Recorded
    {
        // A movement already there is not inserted again: an insertion that writes nothing may still use up a
        // position.
        $entry = $this->read($movement->key, $lock);
        $new = false;

        if (!$entry instanceof LedgerEntry) {
            $new = $this->insert($movement, $at);
            $entry = $this->read($movement->key, $lock) ?? throw new LogicException(\sprintf('The movement "%s" is neither written nor found.', $movement->key->value));
        }

        if (!$entry->movement->sameAs($movement)) {
            throw MovementConflict::on($movement->key);
        }

        return new Recorded($entry, $new);
    }

    private function read(MovementKey $key, string $lock): ?LedgerEntry
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT %s FROM %s WHERE movement_key = ?', self::COLUMNS, PointsTables::MOVEMENTS).$lock, [$key->value]);

        return false === $row ? null : $this->hydrate($row);
    }

    /**
     * @return list<string>
     */
    private function balanceParameters(Account $account, string $currency): array
    {
        $text = $account->toString();

        return [$text, $text, $currency, $text, $text, $text, $text];
    }

    private function insert(Movement $movement, DateTimeImmutable $at): bool
    {
        $values = [
            $movement->key->value,
            $movement->kind->value,
            $movement->currency,
            $movement->debit->toString(),
            $movement->credit->toString(),
            $movement->amount,
            $this->utc($movement->occurredAt),
            $this->utc($at),
            $movement->cause,
            $movement->reverses?->value,
        ];
        $types = [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::STRING, ParameterType::STRING];

        return 0 < $this->connection->executeStatement(self::insertion($this->connection->getDatabasePlatform()), $values, $types);
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<LedgerEntry>
     */
    private function entries(string $sql, array $parameters): array
    {
        return array_map($this->hydrate(...), $this->connection->fetchAllAssociative($sql, $parameters));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): LedgerEntry
    {
        return new LedgerEntry(
            $this->integer($row['position']),
            new Movement(
                MovementKey::fromString($this->text($row['movement_key'])),
                MovementKind::from($this->text($row['kind'])),
                $this->text($row['currency']),
                Account::fromString($this->text($row['debit'])),
                Account::fromString($this->text($row['credit'])),
                $this->integer($row['amount']),
                $this->date($row['occurred_at']),
                null === $row['cause'] ? null : $this->text($row['cause']),
                null === $row['reverses'] ? null : MovementKey::fromString($this->text($row['reverses'])),
            ),
            $this->date($row['recorded_at']),
        );
    }

    private function utc(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->setTimezone(new DateTimeZone('UTC'));
    }

    private function date(mixed $value): DateTimeImmutable
    {
        return new DateTimeImmutable($this->text($value), new DateTimeZone('UTC'));
    }

    private function text(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('A text column holds %s.', get_debug_type($value)));
        }

        return $value;
    }

    private function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && 1 === preg_match('/^-?\d+$/D', $value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException(\sprintf('An integer column holds %s.', get_debug_type($value)));
    }
}

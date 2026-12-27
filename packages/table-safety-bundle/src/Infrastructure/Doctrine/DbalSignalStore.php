<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Contract\SignalStore;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;

/**
 * The signals in `tilttek_table_safety_signal`, through a DBAL connection. An anonymous signal's row has no author;
 * the last signals of a table, and its last check-in, are read through the index on the table and the microsecond they
 * were raised at, so that two signals of the same second keep their order. The moments read back are to the second.
 * The answers to a check-in are counted in the database by the check-in their row names, never read.
 */
final readonly class DbalSignalStore implements SignalStore
{
    private const string COLUMNS = 'id, table_ref, kind, audience, raised_at, raised_by, acknowledged_at, check_in';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(Signal $signal): void
    {
        $this->connection->insert(TableSafetyTables::SIGNALS, [
            'id' => $signal->id,
            'table_ref' => $signal->table->toString(),
            'kind' => $signal->kind->value,
            'audience' => $signal->audience->value,
            'raised_at' => Rows::utc($signal->raisedAt),
            'raised_us' => Rows::microseconds($signal->raisedAt),
            'raised_by' => $signal->raisedBy?->toString(),
            'acknowledged_at' => $signal->acknowledgedAt instanceof DateTimeImmutable ? Rows::utc($signal->acknowledgedAt) : null,
            'check_in' => $signal->checkIn,
        ], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, ParameterType::INTEGER, ParameterType::STRING, Types::DATETIME_IMMUTABLE, ParameterType::STRING]);
    }

    #[Override]
    public function acknowledge(ResourceReference $table, string $id, DateTimeImmutable $at): ?Signal
    {
        $changed = $this->connection->executeStatement(
            \sprintf('UPDATE %s SET acknowledged_at = ? WHERE id = ? AND %s AND acknowledged_at IS NULL', TableSafetyTables::SIGNALS, Rows::same('table_ref')),
            [Rows::utc($at), $id, $table->toString(), $table->toString()],
            [Types::DATETIME_IMMUTABLE],
        );

        return 0 === $changed ? null : $this->where('id = ?', [$id], 'id')[0] ?? null;
    }

    #[Override]
    public function recent(ResourceReference $table, ?DateTimeImmutable $after = null, int $limit = 100, ?Audience $audience = null): array
    {
        $condition = Rows::same('table_ref');
        $parameters = [$table->toString(), $table->toString()];
        $types = [ParameterType::STRING, ParameterType::STRING];

        if ($after instanceof DateTimeImmutable) {
            $condition .= ' AND raised_us > ?';
            $parameters[] = Rows::microseconds($after);
            $types[] = ParameterType::INTEGER;
        }

        if ($audience instanceof Audience) {
            $condition .= ' AND audience = ?';
            $parameters[] = $audience->value;
            $types[] = ParameterType::STRING;
        }

        return array_reverse($this->where($condition, $parameters, 'raised_us DESC, id DESC', $limit, $types));
    }

    #[Override]
    public function unacknowledged(ResourceReference $table, int $limit, ?string $after = null): array
    {
        [$condition, $parameters] = $this->waiting($table);
        $raisedAt = null === $after ? false : $this->connection->fetchOne('SELECT raised_us FROM '.TableSafetyTables::SIGNALS.' WHERE id = ? AND '.Rows::same('table_ref'), [$after, $table->toString(), $table->toString()]);

        if (false !== $raisedAt) {
            $raisedAt = Rows::integer($raisedAt);
            $condition .= ' AND (raised_us > ? OR (raised_us = ? AND id > ?))';
            $parameters[] = $raisedAt;
            $parameters[] = $raisedAt;
            $parameters[] = $after;
        }

        return $this->where($condition, $parameters, 'raised_us, id', $limit, array_map(static fn (int|string|null $value): ParameterType => \is_int($value) ? ParameterType::INTEGER : ParameterType::STRING, $parameters));
    }

    #[Override]
    public function countUnacknowledged(ResourceReference $table): int
    {
        [$condition, $parameters] = $this->waiting($table);

        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COUNT(*) FROM %s WHERE %s', TableSafetyTables::SIGNALS, $condition), $parameters));
    }

    #[Override]
    public function lastCheckIn(ResourceReference $table): ?Signal
    {
        return $this->where(Rows::same('table_ref').' AND kind = ?', [$table->toString(), $table->toString(), SignalKind::CheckIn->value], 'raised_us DESC, id DESC', 1)[0] ?? null;
    }

    #[Override]
    public function countAnswers(ResourceReference $table, string $checkIn): array
    {
        $counts = [];
        $rows = $this->connection->fetchAllAssociative(
            \sprintf('SELECT kind, COUNT(*) AS answers FROM %s WHERE check_in = ? AND %s GROUP BY kind', TableSafetyTables::SIGNALS, Rows::same('table_ref')),
            [$checkIn, $table->toString(), $table->toString()],
        );

        foreach ($rows as $row) {
            $counts[Rows::text($row['kind'])] = Rows::integer($row['answers']);
        }

        return $counts;
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        return $this->where(Rows::same('raised_by'), [$participant->toString(), $participant->toString()], 'raised_us, id');
    }

    #[Override]
    public function forgetParticipant(ResourceReference $participant): int
    {
        return (int) $this->connection->executeStatement(\sprintf('UPDATE %s SET raised_by = NULL WHERE %s', TableSafetyTables::SIGNALS, Rows::same('raised_by')), [$participant->toString(), $participant->toString()]);
    }

    #[Override]
    public function purge(DateTimeImmutable $before): int
    {
        return (int) $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE raised_at < ?', TableSafetyTables::SIGNALS), [Rows::utc($before)], [Types::DATETIME_IMMUTABLE]);
    }

    /**
     * The condition of the table's alerts not seen yet, and its parameters.
     *
     * @return array{string, list<string>}
     */
    private function waiting(ResourceReference $table): array
    {
        $alerts = array_map(static fn (SignalKind $kind): string => $kind->value, SignalKind::alerts());

        return [
            \sprintf('%s AND acknowledged_at IS NULL AND kind IN (%s)', Rows::same('table_ref'), implode(', ', array_fill_keys($alerts, '?'))),
            [$table->toString(), $table->toString(), ...$alerts],
        ];
    }

    /**
     * @param list<string|int>           $parameters
     * @param list<ParameterType|string> $types
     *
     * @return list<Signal>
     */
    private function where(string $condition, array $parameters, string $order, ?int $limit = null, array $types = []): array
    {
        $sql = \sprintf('SELECT %s FROM %s WHERE %s ORDER BY %s', self::COLUMNS, TableSafetyTables::SIGNALS, $condition, $order);

        return $this->signals(null === $limit ? $sql : $this->connection->getDatabasePlatform()->modifyLimitQuery($sql, $limit), $parameters, $types);
    }

    /**
     * @param list<string|int>           $parameters
     * @param list<ParameterType|string> $types
     *
     * @return list<Signal>
     */
    private function signals(string $sql, array $parameters, array $types = []): array
    {
        $signals = [];

        foreach ($this->connection->fetchAllAssociative($sql, $parameters, $types) as $row) {
            $signals[] = new Signal(
                Rows::text($row['id']),
                ResourceReference::fromString(Rows::text($row['table_ref'])),
                SignalKind::from(Rows::text($row['kind'])),
                Audience::from(Rows::text($row['audience'])),
                Rows::date($row['raised_at']),
                null === $row['raised_by'] ? null : ResourceReference::fromString(Rows::text($row['raised_by'])),
                null === $row['acknowledged_at'] ? null : Rows::date($row['acknowledged_at']),
                null === $row['check_in'] ? null : Rows::text($row['check_in']),
            );
        }

        return $signals;
    }
}

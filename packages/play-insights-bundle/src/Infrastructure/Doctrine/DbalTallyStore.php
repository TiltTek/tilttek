<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Override;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;
use UnexpectedValueException;

/**
 * The counts in `tilttek_play_insights_tally`, through a DBAL connection. `add()` increments the row in one update and
 * inserts it when there is none; when two requests insert the same row at once, the primary key refuses the second,
 * which then increments the row the first inserted. The insert runs in a savepoint of the caller's transaction, so that
 * the refused insert never spoils a transaction PostgreSQL would otherwise abort.
 */
final readonly class DbalTallyStore implements TallyStore
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(TallyKey $key, string $day, int $count): void
    {
        $row = ['kind' => $key->kind->value, 'day' => $day, 'name' => $key->name, 'part' => $key->part, 'outcome' => $key->outcomeColumn()];

        if ($this->increment($row, $count)) {
            return;
        }

        try {
            $this->connection->transactional(static fn (Connection $connection): int|string => $connection->insert(PlayInsightsTables::TALLIES, [...$row, 'total' => $count]));
        } catch (UniqueConstraintViolationException) {
            $this->increment($row, $count);
        }
    }

    #[Override]
    public function between(TallyKind $kind, string $firstDay, string $lastDay): array
    {
        $rows = $this->connection->fetchAllAssociative(
            \sprintf('SELECT day, name, part, outcome, total FROM %s WHERE kind = ? AND day >= ? AND day <= ? ORDER BY day, name, part, outcome', PlayInsightsTables::TALLIES),
            [$kind->value, $firstDay, $lastDay],
        );

        return array_map(fn (array $row): Tally => new Tally(
            TallyKey::fromColumns($kind, $this->text($row['name']), $this->text($row['part']), $this->text($row['outcome'])),
            $this->text($row['day']),
            $this->count($row['total']),
        ), $rows);
    }

    /**
     * @param array{kind: string, day: string, name: string, part: string, outcome: string} $row
     */
    private function increment(array $row, int $count): bool
    {
        return 0 < $this->connection->executeStatement(
            \sprintf('UPDATE %s SET total = total + ? WHERE kind = ? AND day = ? AND name = ? AND part = ? AND outcome = ?', PlayInsightsTables::TALLIES),
            [$count, ...array_values($row)],
        );
    }

    /**
     * A total as the driver fetches a big integer: a number, or its digits as text.
     */
    private function count(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw new UnexpectedValueException(\sprintf('The total of a row holds %s.', get_debug_type($value)));
        }

        return (int) $value;
    }

    private function text(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('A text column of the counts holds %s.', get_debug_type($value)));
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Override;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository;

/**
 * The goals in `tilttek_reading_goal`, through a DBAL connection, one per reader and year: a goal saved updates the
 * row of its year, or inserts it; two first goals saved at once leave the last one written. It keeps nothing between
 * two calls.
 */
final readonly class DbalGoalRepository implements GoalRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function goal(string $member, int $year): ?ReadingGoal
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT year, target, unit FROM %s WHERE %s AND year = ?', ReadingTables::GOALS, Rows::same('member')), [$member, $member, $year]);

        return false === $row ? null : $this->hydrate($row);
    }

    #[Override]
    public function save(string $member, ReadingGoal $goal): void
    {
        $values = ['target' => $goal->target, 'unit' => $goal->unit?->value];
        $key = ['member' => $member, 'year' => $goal->year];

        // Before the update: MySQL would take the row of the other member for this one's.
        Rows::assertFree($this->connection, ReadingTables::GOALS, Rows::near('member').' AND year = ?', [$member, $member, $goal->year]);

        // A driver counts the rows an UPDATE matched or the rows it changed: an insertion that meets the row of the
        // year, unchanged or written by another request in between, updates it.
        if (0 < $this->connection->update(ReadingTables::GOALS, $values, $key)) {
            return;
        }

        try {
            $this->connection->insert(ReadingTables::GOALS, $key + $values);
        } catch (UniqueConstraintViolationException) {
            $this->connection->update(ReadingTables::GOALS, $values, $key);
        }
    }

    #[Override]
    public function remove(string $member, int $year): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND year = ?', ReadingTables::GOALS, Rows::same('member')), [$member, $member, $year]);
    }

    /**
     * Every goal of the reader, by year.
     *
     * @return list<ReadingGoal>
     */
    public function goalsOf(string $member): array
    {
        return array_map(
            $this->hydrate(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT year, target, unit FROM %s WHERE %s ORDER BY year', ReadingTables::GOALS, Rows::same('member')), [$member, $member]),
        );
    }

    /**
     * Deletes every goal of the reader.
     */
    public function eraseMember(string $member): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ReadingTables::GOALS, Rows::same('member')), [$member, $member]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ReadingGoal
    {
        $year = Rows::integer($row['year']);
        $target = Rows::integer($row['target']);
        $unit = Rows::nullableText($row['unit']);

        return null === $unit ? ReadingGoal::books($year, $target) : ReadingGoal::amount($year, $target, ReadingUnit::from($unit));
    }
}

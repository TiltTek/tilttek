<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\GameShelf\BringableGame;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;

/**
 * The shelves, their copies, their wishes and their notes, through a DBAL connection.
 *
 * A change compares the version in the `UPDATE` itself, then writes what differs in the same transaction. A writer that
 * finds another version, a member who has a shelf already, a deadlock or a lock held too long writes nothing and throws
 * `ShelfConflict`. In a transaction of the application that a deadlock undid, the exception of Doctrine goes through:
 * trying again there would write outside any transaction.
 *
 * A shelf is read in several statements: its version is read again after the last one, and the reading starts over when it
 * moved, so that no shelf is a mix of two versions. The store keeps nothing between two calls.
 */
final readonly class DbalShelfStore implements ShelfRegistry, ShelfStore
{
    /** How many times a shelf may change under its reading before the store gives up. */
    private const int READS = 5;

    /** The rows one statement writes: a first import may bring thousands. */
    private const int INSERTED = 50;

    /** The members, or the rows to delete, one statement names. */
    private const int NAMED = 500;

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function shelf(string $member): Shelf
    {
        for ($read = 0; $read < self::READS; ++$read) {
            $head = $this->head($member);

            if (null === $head) {
                return new Shelf($member);
            }

            $sequence = Rows::integer($head['seq']);
            $version = Rows::integer($head['version']);
            $copies = $this->rows('SELECT * FROM '.CopyRecord::TABLE.' WHERE shelf = ? ORDER BY position', $sequence);
            $wishes = $this->rows('SELECT * FROM '.WishRecord::TABLE.' WHERE shelf = ? ORDER BY position', $sequence);
            $notes = $this->rows('SELECT * FROM '.NoteRecord::TABLE.' WHERE shelf = ? ORDER BY position', $sequence);
            $after = $this->head($member);

            if (null !== $after && Rows::integer($after['seq']) === $sequence && Rows::integer($after['version']) === $version) {
                return new Shelf(
                    $member,
                    array_map(Rows::copy(...), $copies),
                    array_map(Rows::wish(...), $wishes),
                    array_map(Rows::note(...), $notes),
                    Rows::visibility($head['shelf_visibility']),
                    Rows::visibility($head['wishlist_visibility']),
                    $version,
                );
            }
        }

        throw ShelfConflict::changed($member);
    }

    #[Override]
    public function save(Shelf $shelf): Shelf
    {
        $this->write($shelf, function () use ($shelf): void {
            $values = [
                'shelf_visibility' => $shelf->shelfVisibility->value,
                'wishlist_visibility' => $shelf->wishlistVisibility->value,
                'version' => $shelf->version + 1,
            ];

            if (0 === $shelf->version) {
                $this->connection->insert(ShelfRecord::TABLE, ['member' => $shelf->member, 'nights' => false] + $values, ['nights' => Types::BOOLEAN]);
            } elseif (1 !== $this->connection->update(ShelfRecord::TABLE, $values, ['member' => $shelf->member, 'version' => $shelf->version])) {
                throw ShelfConflict::changed($shelf->member);
            }

            $sequence = Rows::integer($this->head($shelf->member)['seq'] ?? throw ShelfConflict::changed($shelf->member));
            $copies = [];
            $wishes = [];
            $notes = [];

            foreach ($shelf->copies() as $copy) {
                $copies[$copy->id] = Rows::ofCopy($copy);
            }

            foreach ($shelf->wishes() as $wish) {
                $wishes[$wish->game] = Rows::ofWish($wish);
            }

            foreach ($shelf->notes() as $note) {
                $notes[$note->game] = Rows::ofNote($note);
            }

            $this->writeRows(CopyRecord::TABLE, 'copy_id', $sequence, $copies, static fn (array $row): array => Rows::ofCopy(Rows::copy($row)));
            $this->writeRows(WishRecord::TABLE, 'game', $sequence, $wishes, static fn (array $row): array => Rows::ofWish(Rows::wish($row)));
            $this->writeRows(NoteRecord::TABLE, 'game', $sequence, $notes, static fn (array $row): array => Rows::ofNote(Rows::note($row)));
        });

        return $shelf->withVersion($shelf->version + 1);
    }

    #[Override]
    public function delete(Shelf $shelf): void
    {
        $this->write($shelf, function () use ($shelf): void {
            $head = $this->head($shelf->member) ?? throw ShelfConflict::changed($shelf->member);
            $sequence = Rows::integer($head['seq']);

            // The rows that name the shelf go first: SQLite ignores the foreign keys unless told otherwise.
            foreach ([CopyRecord::TABLE, WishRecord::TABLE, NoteRecord::TABLE] as $table) {
                $this->connection->delete($table, ['shelf' => $sequence]);
            }

            if (1 !== $this->connection->delete(ShelfRecord::TABLE, ['seq' => $sequence, 'version' => $shelf->version])) {
                throw ShelfConflict::changed($shelf->member);
            }
        });
    }

    #[Override]
    public function showsAtNights(string $member): bool
    {
        $head = $this->head($member);

        return null !== $head && Rows::boolean($head['nights']);
    }

    #[Override]
    public function showAtNights(string $member, bool $shown): void
    {
        if (!$this->isCut($member)) {
            $this->connection->update(ShelfRecord::TABLE, ['nights' => $shown], ['member' => $member], ['nights' => Types::BOOLEAN]);
        }
    }

    #[Override]
    public function bringable(array $members, int $limit): iterable
    {
        foreach (array_chunk($members, self::NAMED) as $named) {
            $shelves = [];

            foreach ($this->connection->fetchAllAssociative(
                'SELECT seq, member FROM '.ShelfRecord::TABLE.' WHERE nights = ? AND member IN (?)',
                [true, $named],
                [ParameterType::BOOLEAN, ArrayParameterType::STRING],
            ) as $row) {
                $shelves[Rows::text($row['member'])] = Rows::integer($row['seq']);
            }

            foreach ($named as $member) {
                if ($limit < 1) {
                    return;
                }

                if (!isset($shelves[$member])) {
                    continue;
                }

                $games = $this->connection->createQueryBuilder()
                    ->select('game')
                    ->from(CopyRecord::TABLE)
                    ->where('shelf = :shelf AND owned = :yes AND bringable = :yes')
                    ->groupBy('game')
                    ->orderBy('MIN(position)')
                    ->setMaxResults($limit)
                    ->setParameter('shelf', $shelves[$member], ParameterType::INTEGER)
                    ->setParameter('yes', true, ParameterType::BOOLEAN)
                    ->executeQuery()
                    ->fetchFirstColumn();

                foreach ($games as $game) {
                    yield new BringableGame(Rows::text($game), $member);
                }

                $limit -= \count($games);
            }
        }
    }

    /**
     * @param callable(): void $work
     */
    private function write(Shelf $shelf, callable $work): void
    {
        try {
            Atomic::run($this->connection, $work);
        } catch (UniqueConstraintViolationException|ForeignKeyConstraintViolationException|RetryableException $failure) {
            // Whether the transaction of the application can only be rolled back.
            $undone = $this->connection->isTransactionActive() && $this->connection->isRollbackOnly();

            throw $undone ? $failure : ShelfConflict::changed($shelf->member);
        }
    }

    /**
     * Writes the rows that differ only: a member changes one copy of thousands at a time.
     *
     * @param literal-string                                                     $table
     * @param literal-string                                                     $key   the column that names a row of a shelf
     * @param array<string, array<literal-string, scalar|null>>                  $rows  by key, in their order
     * @param callable(array<string, mixed>): array<literal-string, scalar|null> $read  the values of a row kept, as `$rows` has them
     */
    private function writeRows(string $table, string $key, int $sequence, array $rows, callable $read): void
    {
        $kept = [];
        $before = [];

        foreach ($this->rows('SELECT * FROM '.$table.' WHERE shelf = ?', $sequence) as $row) {
            $id = Rows::text($row[$key]);
            $kept[$id] = Rows::integer($row['position']);
            $before[$id] = $read($row);
        }

        foreach (array_chunk(array_keys(array_diff_key($kept, $rows)), self::NAMED) as $gone) {
            $this->connection->executeStatement('DELETE FROM '.$table.' WHERE shelf = ? AND '.$key.' IN (?)', [$sequence, $gone], [ParameterType::INTEGER, ArrayParameterType::STRING]);
        }

        $positions = Positions::of($kept, array_keys($rows));
        $added = [];

        foreach ($rows as $id => $values) {
            if (!isset($before[$id])) {
                $added[] = ['shelf' => $sequence, $key => $id, 'position' => $positions[$id]] + $values;
            } elseif ($before[$id] !== $values || $kept[$id] !== $positions[$id]) {
                $values = ['position' => $positions[$id]] + $values;
                $this->connection->update($table, $values, ['shelf' => $sequence, $key => $id], $this->types($values));
            }
        }

        foreach (array_chunk($added, self::INSERTED) as $chunk) {
            $this->insert($table, $chunk);
        }
    }

    /**
     * @param literal-string                                     $table
     * @param non-empty-list<array<literal-string, scalar|null>> $rows  of the same columns
     */
    private function insert(string $table, array $rows): void
    {
        $columns = array_keys($rows[0]);
        $places = '('.implode(', ', array_pad([], \count($columns), '?')).')';
        $values = [];
        $types = [];

        foreach ($rows as $row) {
            foreach ($row as $value) {
                $values[] = $value;
                $types[] = \is_bool($value) ? ParameterType::BOOLEAN : ParameterType::STRING;
            }
        }

        $this->connection->executeStatement(
            'INSERT INTO '.$table.' ('.implode(', ', $columns).') VALUES '.implode(', ', array_pad([], \count($rows), $places)),
            $values,
            $types,
        );
    }

    /**
     * @param array<literal-string, scalar|null> $values
     *
     * @return array<literal-string, string>
     */
    private function types(array $values): array
    {
        return array_map(static fn (): string => Types::BOOLEAN, array_filter($values, is_bool(...)));
    }

    /**
     * The driver of PostgreSQL cuts a text at its first null character, and would find the shelf of another member.
     */
    private function isCut(string $member): bool
    {
        return str_contains($member, "\0");
    }

    /**
     * @return array<string, mixed>|null
     */
    private function head(string $member): ?array
    {
        if ($this->isCut($member)) {
            return null;
        }

        $head = $this->connection->fetchAssociative('SELECT seq, shelf_visibility, wishlist_visibility, nights, version FROM '.ShelfRecord::TABLE.' WHERE member = ?', [$member]);

        return false === $head ? null : $head;
    }

    /**
     * @param literal-string $sql
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, int $sequence): array
    {
        return $this->connection->fetchAllAssociative($sql, [$sequence]);
    }
}

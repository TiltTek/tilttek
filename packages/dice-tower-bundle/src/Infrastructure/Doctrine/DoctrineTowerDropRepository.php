<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * The log of the towers in the tables `tilttek_dice_tower_drop` and `tilttek_dice_tower_cursor`, through the entity
 * manager: each table's cursor is advanced in a transaction whose `UPDATE` locks its row, so that two processes
 * dropping in one tower at once never share a position. Each append and erasure is flushed.
 */
final readonly class DoctrineTowerDropRepository implements TowerDropRepository
{
    /** MySQL's `utf8mb4_bin` ignores the spaces that end a text, which the lengths tell apart. */
    private const string OF_TABLE = 'drop.table = :table AND LENGTH(drop.table) = LENGTH(:table)';

    private const string OF_CURSOR = 'tower_table = ? AND LENGTH(tower_table) = LENGTH(?)';

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function append(ResourceReference $table, string $roll, ?ResourceReference $roller, DateTimeImmutable $at): TowerDrop
    {
        $drop = TowerDrop::drop($table, $this->advance($table, TowerCursor::LAST_POSITION), $roll, $roller, $at);
        $this->entityManager->persist($drop);
        $this->entityManager->flush();

        return $drop;
    }

    #[Override]
    public function after(ResourceReference $table, int $position, int $limit): array
    {
        /** @var list<TowerDrop> */
        return $this->entityManager->createQueryBuilder()
            ->select('drop')
            ->from(TowerDrop::class, 'drop')
            ->where(self::OF_TABLE)
            ->andWhere('drop.position > :position')
            ->orderBy('drop.position', 'ASC')
            ->setParameter('table', $table->toString())
            ->setParameter('position', $position)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    #[Override]
    public function latest(ResourceReference $table, int $limit): array
    {
        /** @var list<TowerDrop> $drops */
        $drops = $this->entityManager->createQueryBuilder()
            ->select('drop')
            ->from(TowerDrop::class, 'drop')
            ->where(self::OF_TABLE)
            ->orderBy('drop.position', 'DESC')
            ->setParameter('table', $table->toString())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_reverse($drops);
    }

    #[Override]
    public function at(ResourceReference $table, int $position): ?TowerDrop
    {
        $drop = $this->entityManager->getRepository(TowerDrop::class)->findOneBy(['table' => $table->toString(), 'position' => $position]);

        return $drop instanceof TowerDrop && $drop->table()->equals($table) ? $drop : null;
    }

    #[Override]
    public function eraseRoller(ResourceReference $roller): int
    {
        /** @var list<TowerDrop> $drops */
        $drops = $this->entityManager->createQueryBuilder()
            ->select('drop')
            ->from(TowerDrop::class, 'drop')
            ->where('drop.roller = :roller AND LENGTH(drop.roller) = LENGTH(:roller)')
            ->setParameter('roller', $roller->toString())
            ->getQuery()
            ->getResult();

        foreach ($drops as $drop) {
            $this->entityManager->remove($drop);
        }

        $this->entityManager->flush();

        return \count($drops);
    }

    #[Override]
    public function generation(ResourceReference $table): int
    {
        return self::integer($this->entityManager->getConnection()->fetchOne(
            \sprintf('SELECT %s FROM %s WHERE %s', TowerCursor::GENERATION, TowerCursor::TABLE, self::OF_CURSOR),
            [$table->toString(), $table->toString()],
        ));
    }

    #[Override]
    public function renew(ResourceReference $table): int
    {
        return $this->advance($table, TowerCursor::GENERATION);
    }

    /**
     * Adds one to a column of the table's cursor and gives its new value; the first time, the cursor is created with
     * one in that column.
     *
     * @param TowerCursor::LAST_POSITION|TowerCursor::GENERATION $column
     *
     * @throws InvalidArgumentException when a table whose reference differs by final spaces only has a tower, on a
     *                                  database that ignores them
     */
    private function advance(ResourceReference $table, string $column): int
    {
        $reference = $table->toString();
        $twice = [$reference, $reference];
        $update = \sprintf('UPDATE %1$s SET %2$s = %2$s + 1 WHERE %3$s', TowerCursor::TABLE, $column, self::OF_CURSOR);

        return $this->entityManager->getConnection()->transactional(static function (Connection $connection) use ($reference, $twice, $column, $update): int {
            if (0 === $connection->executeStatement($update, $twice)) {
                try {
                    // In a savepoint: on PostgreSQL, a failed statement would otherwise abort the whole transaction.
                    $connection->transactional(static fn (Connection $savepoint): int|string => $savepoint->insert(TowerCursor::TABLE, [
                        'tower_table' => $reference,
                        TowerCursor::LAST_POSITION => TowerCursor::LAST_POSITION === $column ? 1 : 0,
                        TowerCursor::GENERATION => TowerCursor::GENERATION === $column ? 1 : 0,
                    ]));
                } catch (UniqueConstraintViolationException) {
                    // Another process created the cursor between the two statements, or it is another table's.
                    $connection->executeStatement($update, $twice);
                }
            }

            $value = $connection->fetchOne(\sprintf('SELECT %s FROM %s WHERE %s', $column, TowerCursor::TABLE, self::OF_CURSOR), $twice);

            if (false === $value) {
                throw new InvalidArgumentException(\sprintf('The table "%s" differs by final spaces only from one that has a tower, and MySQL and MariaDB take the two for the same: give each its own reference.', $reference));
            }

            return self::integer($value);
        });
    }

    /**
     * A column read from the cursors, which a driver may give as a string; no row reads as 0.
     */
    private static function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}

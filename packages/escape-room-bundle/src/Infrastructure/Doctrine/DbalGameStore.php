<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\EscapeRoomBundle\Application\Contract\GameRecord;
use Tilttek\EscapeRoomBundle\Application\Contract\GameStore;
use UnexpectedValueException;

/**
 * The games in `tilttek_escape_room_game`: each as the JSON of the plain values `Game::toArray()` writes, in UTC, with
 * its room, team and session beside it, the moment its countdown reaches zero, and its revision. A write lands by one
 * statement conditioned on the revision read, which locks the row until the end of its transaction.
 */
final readonly class DbalGameStore implements GameStore
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function create(string $id, array $values, ?DateTimeImmutable $deadline): bool
    {
        return 1 === (int) $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), 'INTO '.EscapeRoomTables::GAMES.' (id, room, team, session, deadline, state, revision) VALUES (?, ?, ?, ?, ?, ?, 0)', 'id'),
            [$id, ...$this->row($values, $deadline)],
            [4 => Types::DATETIME_UTC_IMMUTABLE],
        );
    }

    #[Override]
    public function update(string $id, int $revision, array $values, ?DateTimeImmutable $deadline): bool
    {
        return 1 === (int) $this->connection->executeStatement(
            'UPDATE '.EscapeRoomTables::GAMES.' SET room = ?, team = ?, session = ?, deadline = ?, state = ?, revision = revision + 1 WHERE id = ? AND revision = ?',
            [...$this->row($values, $deadline), $id, $revision],
            [3 => Types::DATETIME_UTC_IMMUTABLE],
        );
    }

    #[Override]
    public function claimExpiry(string $id): bool
    {
        return 1 === $this->connection->executeStatement('UPDATE '.EscapeRoomTables::GAMES.' SET deadline = NULL WHERE id = ? AND deadline IS NOT NULL', [$id]);
    }

    #[Override]
    public function find(string $id): ?GameRecord
    {
        $row = $this->connection->fetchAssociative('SELECT state, revision, deadline FROM '.EscapeRoomTables::GAMES.' WHERE id = ?', [$id]);

        return false === $row ? null : new GameRecord($this->values($row['state']), Rows::integer($row['revision']), null === $row['deadline'] ? null : Rows::date($row['deadline']));
    }

    #[Override]
    public function due(DateTimeImmutable $at, int $limit): array
    {
        $ids = $this->connection->createQueryBuilder()
            ->select('id')
            ->from(EscapeRoomTables::GAMES)
            ->where('deadline IS NOT NULL')
            ->andWhere('deadline <= :at')
            ->orderBy('deadline')
            ->addOrderBy('id')
            ->setParameter('at', $at, Types::DATETIME_UTC_IMMUTABLE)
            ->setMaxResults(max(1, $limit))
            ->fetchFirstColumn();

        return array_values(array_map(Rows::text(...), $ids));
    }

    #[Override]
    public function ofTeam(ResourceReference $team): array
    {
        $games = [];

        foreach ($this->connection->fetchAllAssociative('SELECT id, state FROM '.EscapeRoomTables::GAMES.' WHERE '.Rows::same('team').' ORDER BY id', [$team->toString(), $team->toString()]) as $row) {
            $games[Rows::text($row['id'])] = $this->values($row['state']);
        }

        return $games;
    }

    #[Override]
    public function eraseTeam(ResourceReference $team, ResourceReference $pseudonym): int
    {
        return $this->connection->transactional(function (Connection $connection) use ($team, $pseudonym): int {
            // Locked as read, so that a move cannot land between the reading of a state and its pseudonymised copy.
            $rows = Rows::locking($connection->createQueryBuilder()
                ->select('id', 'state')
                ->from(EscapeRoomTables::GAMES)
                ->where('team = :team AND LENGTH(team) = LENGTH(:team)')
                ->orderBy('id')
                ->setParameter('team', $team->toString()), $connection->getDatabasePlatform())
                ->fetchAllAssociative();

            foreach ($rows as $row) {
                $connection->executeStatement('UPDATE '.EscapeRoomTables::GAMES.' SET team = ?, state = ?, revision = revision + 1 WHERE id = ?', [
                    $pseudonym->toString(),
                    $this->json([...$this->values($row['state']), 'team' => $pseudonym->toString(), 'public' => false]),
                    $row['id'],
                ]);
            }

            return \count($rows);
        });
    }

    #[Override]
    public function forget(string ...$ids): int
    {
        $deleted = 0;

        foreach (array_chunk(array_values(array_unique($ids)), 500) as $chunk) {
            $deleted += (int) $this->connection->executeStatement('DELETE FROM '.EscapeRoomTables::GAMES.' WHERE id IN (?)', [$chunk], [ArrayParameterType::STRING]);
        }

        return $deleted;
    }

    /**
     * The columns written beside the identifier, in the order of the statements above.
     *
     * @param array<array-key, mixed> $values
     *
     * @return list<mixed>
     */
    private function row(array $values, ?DateTimeImmutable $deadline): array
    {
        return [$values['room'], $values['team'], $values['session'], $deadline, $this->json($values)];
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private function json(array $values): string
    {
        return json_encode($values, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function values(mixed $state): array
    {
        $values = json_decode(Rows::text($state), true, 32, \JSON_THROW_ON_ERROR);

        if (!\is_array($values)) {
            throw new UnexpectedValueException('The state of a game is an object of values.');
        }

        return $values;
    }
}

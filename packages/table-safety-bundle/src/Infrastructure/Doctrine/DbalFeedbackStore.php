<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Contract\FeedbackStore;
use Tilttek\TableSafety\Feedback\Feedback;
use Tilttek\TableSafety\Feedback\StarsAndWishes;

/**
 * The stars and wishes in `tilttek_table_safety_feedback`, through a DBAL connection: one row per table, session and
 * participant, with the moment of their first stars or wishes and their place in the session. A session's feedback is read in the order of the
 * participants' references, not of their answers.
 */
final readonly class DbalFeedbackStore implements FeedbackStore
{
    private const string NAMED = "participant NOT LIKE '".Feedback::VACATED.":%'";

    private const string COLUMNS = 'table_ref, session, participant, feedback, first_given_at, given_at, place';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function save(Feedback $feedback): void
    {
        Places::write($this->connection, static function (Connection $connection) use ($feedback): void {
            $session = ['table_ref' => $feedback->table->toString(), 'session' => $feedback->session];
            $row = [...$session, 'participant' => $feedback->participant->toString()];
            $place = $connection->fetchOne(\sprintf('SELECT place FROM %s WHERE %s AND %s', TableSafetyTables::FEEDBACK, self::ofTheSession(), Rows::same('participant')), self::key($feedback));
            $place = false === $place ? Places::next($connection, TableSafetyTables::FEEDBACK, 'place', $session) : Rows::integer($place);

            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND %s', TableSafetyTables::FEEDBACK, self::ofTheSession(), Rows::same('participant')), self::key($feedback));
            Rows::assertFree($connection, TableSafetyTables::FEEDBACK, 'table_ref = ? AND session = ? AND participant = ?', array_values($row));
            $connection->insert(TableSafetyTables::FEEDBACK, [
                ...$row,
                'feedback' => Rows::json($feedback->starsAndWishes->toArray()),
                'first_given_at' => Rows::utc($feedback->firstGivenAt),
                'given_at' => Rows::utc($feedback->givenAt),
                'place' => $place,
            ], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::INTEGER]);
        });
    }

    #[Override]
    public function ofSession(ResourceReference $table, string $session): array
    {
        return $this->where(self::ofTheSession(), [$table->toString(), $table->toString(), $session]);
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        return $this->where(Rows::same('participant'), [$participant->toString(), $participant->toString()]);
    }

    #[Override]
    public function eraseParticipant(ResourceReference $participant): int
    {
        return $this->takeOut($this->ofParticipant($participant));
    }

    #[Override]
    public function purge(DateTimeImmutable $before): int
    {
        $purged = 0;

        foreach ($this->connection->fetchAllAssociative(\sprintf('SELECT DISTINCT table_ref, session, LENGTH(table_ref) FROM %s WHERE given_at < ? AND %s', TableSafetyTables::FEEDBACK, self::NAMED), [Rows::utc($before)], [Types::DATETIME_IMMUTABLE]) as $row) {
            $given = array_filter($this->ofSession(ResourceReference::fromString(Rows::text($row['table_ref'])), Rows::text($row['session'])), static fn (Feedback $given): bool => !$given->isVacated());
            $purged += $this->takeOut($given, $before);
        }

        return $purged;
    }

    /**
     * Each feedback replaced by its vacated place, or only those last given before a moment, which the database
     * compares: a feedback given again since it was read stays. A session left with vacated places alone goes whole.
     *
     * @param array<Feedback> $given
     */
    private function takeOut(array $given, ?DateTimeImmutable $before = null): int
    {
        return $this->connection->transactional(static function (Connection $connection) use ($given, $before): int {
            $limit = $before instanceof DateTimeImmutable ? [Rows::utc($before)] : [];
            $taken = 0;
            $sessions = [];

            foreach ($given as $feedback) {
                $place = $feedback->vacated();
                $session = \array_slice(self::key($feedback), 0, 3);
                $sessions[implode("\n", $session)] = $session;
                $taken += Rows::integer($connection->executeStatement(
                    \sprintf('UPDATE %s SET participant = ?, feedback = ?, given_at = ? WHERE %s AND %s%s', TableSafetyTables::FEEDBACK, self::ofTheSession(), Rows::same('participant'), [] === $limit ? '' : ' AND given_at < ?'),
                    [$place->participant->toString(), Rows::json($place->starsAndWishes->toArray()), Rows::utc($place->givenAt), ...self::key($feedback), ...$limit],
                    [2 => Types::DATETIME_IMMUTABLE, 8 => Types::DATETIME_IMMUTABLE],
                ));
            }

            foreach ($sessions as $session) {
                if (false === $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s AND %s', TableSafetyTables::FEEDBACK, self::ofTheSession(), self::NAMED), $session)) {
                    $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND participant LIKE ?', TableSafetyTables::FEEDBACK, self::ofTheSession()), [...$session, Feedback::VACATED.':%']);
                }
            }

            return $taken;
        });
    }

    private static function ofTheSession(): string
    {
        return Rows::same('table_ref').' AND session = ?';
    }

    /**
     * @return list<string> the parameters of `ofTheSession()`, then of `Rows::same()` for the participant
     */
    private static function key(Feedback $feedback): array
    {
        $table = $feedback->table->toString();
        $participant = $feedback->participant->toString();

        return [$table, $table, $feedback->session, $participant, $participant];
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Feedback>
     */
    private function where(string $condition, array $parameters): array
    {
        $feedback = [];

        foreach ($this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE %s ORDER BY participant, table_ref, session', self::COLUMNS, TableSafetyTables::FEEDBACK, $condition), $parameters) as $row) {
            $feedback[] = new Feedback(
                ResourceReference::fromString(Rows::text($row['table_ref'])),
                Rows::text($row['session']),
                ResourceReference::fromString(Rows::text($row['participant'])),
                StarsAndWishes::fromArray(Rows::decode($row['feedback'])),
                Rows::date($row['given_at']),
                Rows::date($row['first_given_at']),
                Rows::integer($row['place']),
            );
        }

        return $feedback;
    }
}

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
            $place = $connection->fetchOne('SELECT place FROM '.TableSafetyTables::FEEDBACK.' WHERE table_ref = ? AND session = ? AND participant = ?', array_values($row));
            $place = false === $place ? Places::next($connection, TableSafetyTables::FEEDBACK, 'place', $session) : Rows::integer($place);

            $connection->delete(TableSafetyTables::FEEDBACK, $row);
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
        return $this->where('table_ref = ? AND session = ?', [$table->toString(), $session]);
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        return $this->where('participant = ?', [$participant->toString()]);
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

        foreach ($this->connection->fetchAllAssociative(\sprintf('SELECT DISTINCT table_ref, session FROM %s WHERE given_at < ? AND %s', TableSafetyTables::FEEDBACK, self::NAMED), [Rows::utc($before)], [Types::DATETIME_IMMUTABLE]) as $row) {
            $session = [Rows::text($row['table_ref']), Rows::text($row['session'])];
            $given = array_filter($this->where('table_ref = ? AND session = ?', $session), static fn (Feedback $given): bool => !$given->isVacated());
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
                $session = [$feedback->table->toString(), $feedback->session];
                $sessions[implode("\n", $session)] = $session;
                $taken += Rows::integer($connection->executeStatement(
                    \sprintf('UPDATE %s SET participant = ?, feedback = ?, given_at = ? WHERE table_ref = ? AND session = ? AND participant = ?%s', TableSafetyTables::FEEDBACK, [] === $limit ? '' : ' AND given_at < ?'),
                    [$place->participant->toString(), Rows::json($place->starsAndWishes->toArray()), Rows::utc($place->givenAt), ...$session, $feedback->participant->toString(), ...$limit],
                    [2 => Types::DATETIME_IMMUTABLE, 6 => Types::DATETIME_IMMUTABLE],
                ));
            }

            foreach ($sessions as $session) {
                if (false === $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE table_ref = ? AND session = ? AND %s', TableSafetyTables::FEEDBACK, self::NAMED), $session)) {
                    $connection->executeStatement(\sprintf('DELETE FROM %s WHERE table_ref = ? AND session = ? AND participant LIKE ?', TableSafetyTables::FEEDBACK), [...$session, Feedback::VACATED.':%']);
                }
            }

            return $taken;
        });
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

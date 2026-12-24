<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\ConsentChecklist;
use Tilttek\TableSafety\Contract\ParticipationStore;
use Tilttek\TableSafety\LinesAndVeils;
use Tilttek\TableSafety\Participation;
use Tilttek\TableSafety\SessionZero\Answers;

/**
 * The participations in `tilttek_table_safety_participation`, through a DBAL connection: one row per table and
 * participant, the answers as JSON, with the moments of the first answer and of the last change and the place in each
 * summary. A table's participations are read in the order of their participants' references, not of their answers.
 */
final readonly class DbalParticipationStore implements ParticipationStore
{
    private const string COLUMNS = 'table_ref, participant, lines_and_veils, consent, session_zero, first_answered_at, updated_at, agreement_place, pact_place';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function find(ResourceReference $table, ResourceReference $participant): ?Participation
    {
        return $this->where('table_ref = ? AND participant = ?', [$table->toString(), $participant->toString()])[0] ?? null;
    }

    #[Override]
    public function save(Participation $participation): void
    {
        Places::write($this->connection, function (Connection $connection) use ($participation): void {
            $table = ['table_ref' => $participation->table->toString()];
            $kept = $this->find($participation->table, $participation->participant);
            $agreementPlace = $participation->answersAgreement() ? $kept->agreementPlace ?? Places::next($connection, TableSafetyTables::PARTICIPATIONS, 'agreement_place', $table) : null;
            $pactPlace = $participation->answersPact() ? $kept->pactPlace ?? Places::next($connection, TableSafetyTables::PARTICIPATIONS, 'pact_place', $table) : null;
            $this->remove($participation->table, $participation->participant);
            $connection->insert(TableSafetyTables::PARTICIPATIONS, [
                ...$table,
                'participant' => $participation->participant->toString(),
                'lines_and_veils' => Rows::json($participation->linesAndVeils->toArray()),
                'consent' => Rows::json($participation->consent->toArray()),
                'session_zero' => Rows::json($participation->sessionZero->toStored()),
                'first_answered_at' => Rows::utc($participation->firstAnsweredAt),
                'updated_at' => Rows::utc($participation->updatedAt),
                'agreement_place' => $agreementPlace,
                'pact_place' => $pactPlace,
            ], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::INTEGER, ParameterType::INTEGER]);
        });
    }

    #[Override]
    public function remove(ResourceReference $table, ResourceReference $participant): void
    {
        $this->connection->delete(TableSafetyTables::PARTICIPATIONS, ['table_ref' => $table->toString(), 'participant' => $participant->toString()]);
    }

    #[Override]
    public function ofTable(ResourceReference $table): array
    {
        return $this->where('table_ref = ?', [$table->toString()]);
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        return $this->where('participant = ?', [$participant->toString()]);
    }

    #[Override]
    public function eraseParticipant(ResourceReference $participant): int
    {
        return (int) $this->connection->delete(TableSafetyTables::PARTICIPATIONS, ['participant' => $participant->toString()]);
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Participation>
     */
    private function where(string $condition, array $parameters): array
    {
        $participations = [];

        foreach ($this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE %s ORDER BY participant, table_ref', self::COLUMNS, TableSafetyTables::PARTICIPATIONS, $condition), $parameters) as $row) {
            $participations[] = new Participation(
                ResourceReference::fromString(Rows::text($row['table_ref'])),
                ResourceReference::fromString(Rows::text($row['participant'])),
                LinesAndVeils::fromArray(Rows::decode($row['lines_and_veils'])),
                ConsentChecklist::fromArray(Rows::decode($row['consent'])),
                Answers::fromArray(Rows::decode($row['session_zero'])),
                Rows::date($row['updated_at']),
                Rows::date($row['first_answered_at']),
                null === $row['agreement_place'] ? null : Rows::integer($row['agreement_place']),
                null === $row['pact_place'] ? null : Rows::integer($row['pact_place']),
            );
        }

        return $participations;
    }
}

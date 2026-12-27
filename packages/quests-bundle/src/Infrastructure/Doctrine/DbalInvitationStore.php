<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Quests\Gathering\Answer;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\Store\InvitationStore;

/**
 * The invitations in `tilttek_quests_invitation`, through a DBAL connection: the member's row for the quest replaced
 * in one transaction.
 */
final readonly class DbalInvitationStore implements InvitationStore
{
    private const string COLUMNS = 'quest, member, team, invited_at, leads, answer, answered_at';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function save(Invitation $invitation): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($invitation): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE quest = ? AND %s', QuestsTables::INVITATIONS, Rows::same('member')), [$invitation->quest, $invitation->member->toString(), $invitation->member->toString()]);
            Rows::assertFree($connection, QuestsTables::INVITATIONS, 'quest = ? AND member = ?', [$invitation->quest, $invitation->member->toString()]);
            $connection->insert(QuestsTables::INVITATIONS, [
                'quest' => $invitation->quest,
                'member' => $invitation->member->toString(),
                'team' => $invitation->team->toString(),
                'invited_at' => Rows::utc($invitation->invitedAt),
                'leads' => $invitation->leads,
                'answer' => $invitation->answer?->value,
                'answered_at' => $invitation->answeredAt instanceof DateTimeImmutable ? Rows::utc($invitation->answeredAt) : null,
            ], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::BOOLEAN, ParameterType::STRING, Types::DATETIME_IMMUTABLE]);
        });
    }

    #[Override]
    public function find(string $quest, ResourceReference $member): ?Invitation
    {
        return $this->read('WHERE quest = ? AND '.Rows::same('member'), [$quest, $member->toString(), $member->toString()])[0] ?? null;
    }

    #[Override]
    public function ofTeam(string $quest, ResourceReference $team): array
    {
        return $this->read('WHERE quest = ? AND '.Rows::same('team').' ORDER BY member', [$quest, $team->toString(), $team->toString()]);
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->read('WHERE '.Rows::same('member').' ORDER BY quest', [$member->toString(), $member->toString()]);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', QuestsTables::INVITATIONS, Rows::same('member')), [$member->toString(), $member->toString()]));
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Invitation>
     */
    private function read(string $where, array $parameters): array
    {
        return array_map(
            static fn (array $row): Invitation => new Invitation(
                Rows::text($row['quest']),
                Rows::reference($row['team']),
                Rows::reference($row['member']),
                Rows::date($row['invited_at']),
                0 !== Rows::integer($row['leads']),
                null === $row['answer'] ? null : Answer::from(Rows::text($row['answer'])),
                Rows::optionalDate($row['answered_at']),
            ),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s %s', self::COLUMNS, QuestsTables::INVITATIONS, $where), $parameters),
        );
    }
}

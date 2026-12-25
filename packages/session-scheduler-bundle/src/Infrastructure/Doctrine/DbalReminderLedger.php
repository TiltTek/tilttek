<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderLedger;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReminderRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;

/**
 * The reminders handed over, through a DBAL connection: the key of the table lets one of two tasks take each.
 */
final readonly class DbalReminderLedger implements ReminderLedger
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function reminded(string $session, DateTimeImmutable $startsAt): array
    {
        return array_map(Rows::text(...), $this->connection->fetchFirstColumn(
            'SELECT m.member FROM '.ReminderRecord::TABLE.' m INNER JOIN '.SessionRecord::TABLE.' x ON x.seq = m.session WHERE x.id = ? AND m.session_start = ?',
            [$session, Rows::stamp($startsAt)],
        ));
    }

    #[Override]
    public function claim(string $session, string $member, DateTimeImmutable $startsAt): bool
    {
        $sequence = $this->sequence($session);

        if (null === $sequence) {
            return false;
        }

        try {
            Atomic::run($this->connection, fn (): int|string => $this->connection->insert(ReminderRecord::TABLE, [
                'session' => $sequence,
                'member' => $member,
                'session_start' => Rows::stamp($startsAt),
            ]));
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    #[Override]
    public function release(string $session, string $member, DateTimeImmutable $startsAt): void
    {
        $sequence = $this->sequence($session);

        if (null !== $sequence) {
            $this->connection->delete(ReminderRecord::TABLE, ['session' => $sequence, 'member' => $member, 'session_start' => Rows::stamp($startsAt)]);
        }
    }

    #[Override]
    public function prune(DateTimeImmutable $before): void
    {
        $this->connection->executeStatement('DELETE FROM '.ReminderRecord::TABLE.' WHERE session_start < ?', [Rows::stamp($before)]);
    }

    #[Override]
    public function forget(string $member): void
    {
        $this->connection->delete(ReminderRecord::TABLE, ['member' => $member]);
    }

    private function sequence(string $session): ?int
    {
        $sequence = $this->connection->fetchOne('SELECT seq FROM '.SessionRecord::TABLE.' WHERE id = ?', [$session]);

        return false === $sequence ? null : Rows::integer($sequence);
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\FeedStore;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;

/**
 * The digests of the calendar addresses, through a DBAL connection.
 */
final readonly class DbalFeedStore implements FeedStore
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function keep(string $member, string $digest, DateTimeImmutable $at): void
    {
        $types = ['created_at' => Types::DATETIME_IMMUTABLE];
        $values = ['digest' => $digest, 'created_at' => Rows::utc($at)];

        $renewed = 0 < $this->connection->update(FeedRecord::TABLE, $values, ['member' => $member], $types);

        if (!$renewed) {
            try {
                Atomic::run($this->connection, fn (): int|string => $this->connection->insert(FeedRecord::TABLE, ['member' => $member] + $values, $types));
            } catch (UniqueConstraintViolationException) {
                // The same member asked twice at once: the last secret drawn is the one that opens.
                $this->connection->update(FeedRecord::TABLE, $values, ['member' => $member], $types);
            }
        }
    }

    #[Override]
    public function memberOf(string $digest): ?string
    {
        $member = $this->connection->fetchOne('SELECT member FROM '.FeedRecord::TABLE.' WHERE digest = ?', [$digest]);

        return false === $member ? null : Rows::text($member);
    }

    #[Override]
    public function givenAt(string $member): ?DateTimeImmutable
    {
        $at = $this->connection->fetchOne('SELECT created_at FROM '.FeedRecord::TABLE.' WHERE member = ?', [$member]);

        return false === $at ? null : Rows::moment($at, $this->connection->getDatabasePlatform());
    }

    #[Override]
    public function remove(string $member): void
    {
        $this->connection->delete(FeedRecord::TABLE, ['member' => $member]);
    }
}

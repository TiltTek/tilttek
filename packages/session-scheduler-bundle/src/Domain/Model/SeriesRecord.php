<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a series, without its players. Its first session is kept in UTC, to the second, beside its time zone: the
 * sessions keep the time of day of that zone.
 *
 * The mapping gives the migrations their tables, and the application rows to read in DQL. `SessionStore` writes them by
 * statements that compare the version themselves, never through the entity manager: the entities are read only, and the
 * database gives the sequence whatever strategy the application prefers.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_session_scheduler_series_id', columns: ['id'])]
#[ORM\Index(name: 'tilttek_session_scheduler_series_master', columns: ['game_master'])]
#[ORM\Index(name: 'tilttek_session_scheduler_series_reminder', columns: ['reminder'])]
final class SeriesRecord
{
    public const string TABLE = 'tilttek_session_scheduler_series';

    /** An identifier as the library takes it: a series, a session, a campaign, a member. */
    public const int IDENTIFIER = 128;

    /** The name of a time zone, or its offset. */
    public const int ZONE = 64;

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq')]
        public readonly int $seq,
        #[ORM\Column(name: 'id', length: self::IDENTIFIER)]
        public readonly string $id,
        #[ORM\Column(name: 'campaign', length: self::IDENTIFIER)]
        public readonly string $campaign,
        #[ORM\Column(name: 'game_master', length: self::IDENTIFIER)]
        public readonly string $gameMaster,
        #[ORM\Column(name: 'starts_at')]
        public readonly DateTimeImmutable $startsAt,
        #[ORM\Column(name: 'time_zone', length: self::ZONE)]
        public readonly string $timeZone,
        #[ORM\Column(name: 'recurrence', type: 'text')]
        public readonly string $recurrence,
        #[ORM\Column(name: 'minutes')]
        public readonly int $minutes,
        #[ORM\Column(name: 'quorum')]
        public readonly int $quorum,
        #[ORM\Column(name: 'notice')]
        public readonly int $notice,
        #[ORM\Column(name: 'reminder', nullable: true)]
        public readonly ?int $reminder,
        #[ORM\Column(name: 'version')]
        public readonly int $version,
    ) {
    }
}

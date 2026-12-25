<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\SessionScheduler\SessionStatus;

/**
 * The row of a session, without its replies. Its start and the occurrence it stands for are kept in UTC, to the second,
 * beside the time zone a postponement counts its days in.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_session_scheduler_session_id', columns: ['id'])]
#[ORM\Index(name: 'tilttek_session_scheduler_session_start', columns: ['status', 'starts_at'])]
#[ORM\Index(name: 'tilttek_session_scheduler_session_series', columns: ['series', 'starts_at'])]
#[ORM\Index(name: 'tilttek_session_scheduler_session_master', columns: ['game_master'])]
final class SessionRecord
{
    public const string TABLE = 'tilttek_session_scheduler_session';

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq')]
        public readonly int $seq,
        #[ORM\Column(name: 'id', length: SeriesRecord::IDENTIFIER)]
        public readonly string $id,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'series', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public readonly SeriesRecord $series,
        #[ORM\Column(name: 'starts_at')]
        public readonly DateTimeImmutable $startsAt,
        #[ORM\Column(name: 'time_zone', length: SeriesRecord::ZONE)]
        public readonly string $timeZone,
        #[ORM\Column(name: 'minutes')]
        public readonly int $minutes,
        #[ORM\Column(name: 'occurrence', nullable: true)]
        public readonly ?DateTimeImmutable $occurrence,
        #[ORM\Column(name: 'off_calendar')]
        public readonly bool $offCalendar,
        #[ORM\Column(name: 'status', length: 32, enumType: SessionStatus::class)]
        public readonly SessionStatus $status,
        #[ORM\Column(name: 'game_master', length: SeriesRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $gameMaster,
        #[ORM\Column(name: 'version')]
        public readonly int $version,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a reminder handed over: to whom, for which start of a session. A session moved is reminded again for its
 * new start. The row goes once that start is past.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_session_scheduler_reminder_start', columns: ['session_start'])]
#[ORM\Index(name: 'tilttek_session_scheduler_reminder_member', columns: ['member'])]
final class ReminderRecord
{
    public const string TABLE = 'tilttek_session_scheduler_reminder';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'session', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly SessionRecord $session,
        #[ORM\Id]
        #[ORM\Column(name: 'member', length: SeriesRecord::IDENTIFIER)]
        public readonly string $member,
        /** In UTC, `20270312T233000Z`: as a text, it is part of the key on every database. */
        #[ORM\Id]
        #[ORM\Column(name: 'session_start', length: 16)]
        public readonly string $sessionStart,
    ) {
    }
}

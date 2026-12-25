<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\SessionScheduler\Reply;

/**
 * The row of what a member answered for a session.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_session_scheduler_reply_member', columns: ['member'])]
final class ReplyRecord
{
    public const string TABLE = 'tilttek_session_scheduler_reply';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'session', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly SessionRecord $session,
        #[ORM\Id]
        #[ORM\Column(name: 'member', length: SeriesRecord::IDENTIFIER)]
        public readonly string $member,
        #[ORM\Column(name: 'reply', length: 32, enumType: Reply::class)]
        public readonly Reply $reply,
    ) {
    }
}

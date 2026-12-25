<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a member's calendar address: the digest of its secret, never the secret.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_session_scheduler_feed_digest', columns: ['digest'])]
final class FeedRecord
{
    public const string TABLE = 'tilttek_session_scheduler_feed';

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'member', length: SeriesRecord::IDENTIFIER)]
        public readonly string $member,
        #[ORM\Column(name: 'digest', length: 64)]
        public readonly string $digest,
        #[ORM\Column(name: 'created_at')]
        public readonly DateTimeImmutable $createdAt,
    ) {
    }
}

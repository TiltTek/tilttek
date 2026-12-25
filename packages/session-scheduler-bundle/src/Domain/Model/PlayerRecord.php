<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a player of a series, by position.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_session_scheduler_player_member', columns: ['member'])]
final class PlayerRecord
{
    public const string TABLE = 'tilttek_session_scheduler_player';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'series', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly SeriesRecord $series,
        #[ORM\Id]
        #[ORM\Column(name: 'member', length: SeriesRecord::IDENTIFIER)]
        public readonly string $member,
        #[ORM\Column(name: 'position')]
        public readonly int $position,
    ) {
    }
}

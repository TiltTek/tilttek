<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a seat, at its position in the play. A guest has no member, and no other trace.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_play_log_seat_once', columns: ['play', 'member'])]
#[ORM\Index(name: 'tilttek_play_log_seat_member', columns: ['member', 'confirmed'])]
final class SeatRecord
{
    public const string TABLE = 'tilttek_play_log_seat';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'play', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly PlayRecord $play,
        #[ORM\Id]
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'member', type: 'string', length: PlayRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $member,
        #[ORM\Column(name: 'score', type: 'integer', nullable: true)]
        public readonly ?int $score,
        #[ORM\Column(name: 'winner', type: 'boolean')]
        public readonly bool $winner,
        #[ORM\Column(name: 'confirmed', type: 'boolean')]
        public readonly bool $confirmed,
    ) {
    }
}

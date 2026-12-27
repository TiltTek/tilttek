<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a member who declined their seat of a play: nobody names them there again until they lift their refusal.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_play_log_refusal_member', columns: ['member'])]
final class RefusalRecord
{
    public const string TABLE = 'tilttek_play_log_refusal';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'play', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly PlayRecord $play,
        #[ORM\Id]
        #[ORM\Column(name: 'member', type: 'string', length: PlayRecord::IDENTIFIER)]
        public readonly string $member,
    ) {
    }
}

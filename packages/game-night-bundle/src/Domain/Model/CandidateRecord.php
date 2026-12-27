<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a game proposed to the vote of a night, at its position among the others.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
final class CandidateRecord
{
    public const string TABLE = 'tilttek_game_night_candidate';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'night', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly NightRecord $night,
        #[ORM\Id]
        #[ORM\Column(name: 'game', type: 'string', length: NightRecord::IDENTIFIER)]
        public readonly string $game,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
    ) {
    }
}

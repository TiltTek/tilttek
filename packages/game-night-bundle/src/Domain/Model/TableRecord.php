<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a table of a night, at its position among the others.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_game_night_table_leader', columns: ['leader'])]
final class TableRecord
{
    public const string TABLE = 'tilttek_game_night_table';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'night', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly NightRecord $night,
        #[ORM\Id]
        #[ORM\Column(name: 'table_id', type: 'string', length: NightRecord::IDENTIFIER)]
        public readonly string $tableId,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'seats', type: 'integer')]
        public readonly int $seats,
        #[ORM\Column(name: 'game', type: 'string', length: NightRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $game,
        #[ORM\Column(name: 'leader', type: 'string', length: NightRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $leader,
    ) {
    }
}

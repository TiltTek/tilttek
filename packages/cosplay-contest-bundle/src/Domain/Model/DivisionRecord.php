<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\CosplayContest\Division;

/**
 * The row of a division, at its position in the contest.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
final readonly class DivisionRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_division';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public ContestRecord $contest,
        #[ORM\Id]
        #[ORM\Column(name: 'id', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $id,
        #[ORM\Column(name: 'position', type: Types::INTEGER)]
        public int $position,
        #[ORM\Column(name: 'label', type: Types::STRING, length: Division::MAX_LABEL)]
        public string $label,
        #[ORM\Column(name: 'capacity', type: Types::INTEGER, nullable: true)]
        public ?int $capacity,
        #[ORM\Column(name: 'stage_seconds', type: Types::INTEGER)]
        public int $stageSeconds,
    ) {
    }
}

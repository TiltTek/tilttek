<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\CosplayContest\Division;

/**
 * The row of a division, at its position in the contest.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
final class DivisionRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_division';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public readonly ContestRecord $contest,
        #[ORM\Id]
        #[ORM\Column(name: 'id', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $id,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'label', type: 'string', length: Division::MAX_LABEL)]
        public readonly string $label,
        #[ORM\Column(name: 'capacity', type: 'integer', nullable: true)]
        public readonly ?int $capacity,
        #[ORM\Column(name: 'stage_seconds', type: 'integer')]
        public readonly int $stageSeconds,
    ) {
    }
}

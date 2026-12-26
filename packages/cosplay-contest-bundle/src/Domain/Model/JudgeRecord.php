<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a judge of a division.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_judge_person', columns: ['person'])]
final readonly class JudgeRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_judge';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public ContestRecord $contest,
        #[ORM\Id]
        #[ORM\Column(name: 'division', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $division,
        #[ORM\Id]
        #[ORM\Column(name: 'person', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $person,
    ) {
    }
}

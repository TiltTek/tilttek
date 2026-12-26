<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of what a judge gave an entry: a JSON map of the scores by criterion.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_score_judge', columns: ['judge'])]
final class ScoreRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_score';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'entry', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public readonly EntryRecord $entry,
        #[ORM\Id]
        #[ORM\Column(name: 'judge', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $judge,
        #[ORM\Column(name: 'scores', type: 'text')]
        public readonly string $scores,
        #[ORM\Column(name: 'given_at', type: 'datetime_immutable')]
        public readonly DateTimeImmutable $givenAt,
    ) {
    }
}

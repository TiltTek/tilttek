<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of what a judge gave an entry: a JSON map of the scores by criterion.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_score_judge', columns: ['judge'])]
final readonly class ScoreRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_score';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'entry', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public EntryRecord $entry,
        #[ORM\Id]
        #[ORM\Column(name: 'judge', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $judge,
        #[ORM\Column(name: 'scores', type: Types::TEXT)]
        public string $scores,
        #[ORM\Column(name: 'given_at', type: Types::DATETIME_IMMUTABLE)]
        public DateTimeImmutable $givenAt,
    ) {
    }
}

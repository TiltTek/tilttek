<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a judge who will not score an entry, as they know one of its contestants.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_recusal_judge', columns: ['judge'])]
final class RecusalRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_recusal';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'entry', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public readonly EntryRecord $entry,
        #[ORM\Id]
        #[ORM\Column(name: 'judge', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $judge,
    ) {
    }
}

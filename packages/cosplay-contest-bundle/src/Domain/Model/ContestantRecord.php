<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a person who wears a costume of an entry.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_contestant_person', columns: ['person'])]
final class ContestantRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_contestant';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'entry', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public readonly EntryRecord $entry,
        #[ORM\Id]
        #[ORM\Column(name: 'person', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $person,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
    ) {
    }
}

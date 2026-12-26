<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a person who wears a costume of an entry.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_contestant_person', columns: ['person'])]
final readonly class ContestantRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_contestant';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'entry', referencedColumnName: 'seq', nullable: false, onDelete: 'CASCADE')]
        public EntryRecord $entry,
        #[ORM\Id]
        #[ORM\Column(name: 'person', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $person,
        #[ORM\Column(name: 'position', type: Types::INTEGER)]
        public int $position,
    ) {
    }
}

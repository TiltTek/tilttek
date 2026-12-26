<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of a vote of the public, under a keyed hash of the badge: neither the badge nor its holder is kept. An entry
 * withdrawn later keeps its votes, so that a badge never votes twice.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
final class VoteRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_vote';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public readonly ContestRecord $contest,
        #[ORM\Id]
        #[ORM\Column(name: 'badge', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $badge,
        #[ORM\Column(name: 'entry', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $entry,
    ) {
    }
}

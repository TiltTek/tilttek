<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Status;

/**
 * The row of an entry, without its contestants; its identifier is unique in its contest. The sequence is the order they
 * registered in, which the waitlist follows.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_cosplay_contest_entry_id', columns: ['contest', 'id'])]
#[ORM\Index(name: 'tilttek_cosplay_contest_entry_by', columns: ['registered_by'])]
final class EntryRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_entry';

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq', type: 'integer')]
        public readonly int $seq,
        #[ORM\Column(name: 'id', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $id,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public readonly ContestRecord $contest,
        #[ORM\Column(name: 'division', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $division,
        #[ORM\Column(name: 'registered_by', type: 'string', length: ContestRecord::IDENTIFIER)]
        public readonly string $registeredBy,
        #[ORM\Column(name: 'persona', type: 'string', length: Entry::MAX_CHARACTER)]
        public readonly string $character,
        #[ORM\Column(name: 'work', type: 'string', length: Entry::MAX_SOURCE)]
        public readonly string $source,
        #[ORM\Column(name: 'stage_seconds', type: 'integer')]
        public readonly int $stageSeconds,
        #[ORM\Column(name: 'music', type: 'string', length: Entry::MAX_MUSIC, nullable: true)]
        public readonly ?string $music,
        #[ORM\Column(name: 'photos', type: 'string', length: 16, enumType: PhotoConsent::class)]
        public readonly PhotoConsent $photos,
        #[ORM\Column(name: 'minor', type: 'boolean')]
        public readonly bool $minor,
        #[ORM\Column(name: 'guardian_consent', type: 'boolean')]
        public readonly bool $guardianConsent,
        #[ORM\Column(name: 'guardian_unconfirmed', type: 'boolean')]
        public readonly bool $guardianUnconfirmed,
        #[ORM\Column(name: 'status', type: 'string', length: 16, enumType: Status::class)]
        public readonly Status $status,
    ) {
    }
}

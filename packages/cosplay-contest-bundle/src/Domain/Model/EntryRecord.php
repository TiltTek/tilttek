<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use Doctrine\DBAL\Types\Types;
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
final readonly class EntryRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_entry';

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq', type: Types::INTEGER)]
        public int $seq,
        #[ORM\Column(name: 'id', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $id,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'contest', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        public ContestRecord $contest,
        #[ORM\Column(name: 'division', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $division,
        #[ORM\Column(name: 'registered_by', type: Types::STRING, length: ContestRecord::IDENTIFIER)]
        public string $registeredBy,
        #[ORM\Column(name: 'persona', type: Types::STRING, length: Entry::MAX_CHARACTER)]
        public string $character,
        #[ORM\Column(name: 'work', type: Types::STRING, length: Entry::MAX_SOURCE)]
        public string $source,
        #[ORM\Column(name: 'stage_seconds', type: Types::INTEGER)]
        public int $stageSeconds,
        #[ORM\Column(name: 'music', type: Types::STRING, length: Entry::MAX_MUSIC, nullable: true)]
        public ?string $music,
        #[ORM\Column(name: 'photos', type: Types::STRING, length: 16, enumType: PhotoConsent::class)]
        public PhotoConsent $photos,
        #[ORM\Column(name: 'minor', type: Types::BOOLEAN)]
        public bool $minor,
        #[ORM\Column(name: 'guardian_consent', type: Types::BOOLEAN)]
        public bool $guardianConsent,
        #[ORM\Column(name: 'status', type: Types::STRING, length: 16, enumType: Status::class)]
        public Status $status,
    ) {
    }
}

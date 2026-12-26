<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\RunningOrder;

/**
 * The row of a contest, without its divisions nor its entries. Its dates are kept in UTC, to the second; its running order
 * and its announced awards are JSON.
 *
 * The mapping gives the migrations their tables, and the application rows to read in DQL. `ShowStore` writes them by
 * statements under a lock, never through the entity manager: the entities are read only.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_cosplay_contest_contest_opens', columns: ['opens_at'])]
final readonly class ContestRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_contest';

    /** An identifier as the library takes it: a contest, a division, an entry, a person. */
    public const int IDENTIFIER = 64;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'id', type: Types::STRING, length: self::IDENTIFIER)]
        public string $id,
        #[ORM\Column(name: 'name', type: Types::STRING, length: Contest::MAX_NAME)]
        public string $name,
        #[ORM\Column(name: 'opens_at', type: Types::DATETIME_IMMUTABLE)]
        public DateTimeImmutable $opens,
        #[ORM\Column(name: 'closes_at', type: Types::DATETIME_IMMUTABLE)]
        public DateTimeImmutable $closes,
        #[ORM\Column(name: 'entries_per_person', type: Types::INTEGER)]
        public int $entriesPerPerson,
        #[ORM\Column(name: 'changeover_seconds', type: Types::INTEGER)]
        public int $changeoverSeconds,
        #[ORM\Column(name: 'published', type: Types::BOOLEAN)]
        public bool $published,
        #[ORM\Column(name: 'best_in_show', type: Types::BOOLEAN)]
        public bool $bestInShow,
        #[ORM\Column(name: 'show_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $showAt,
        #[ORM\Column(name: 'judging_opens_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $judgingOpens,
        #[ORM\Column(name: 'judging_closes_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $judgingCloses,
        #[ORM\Column(name: 'vote_opens_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $voteOpens,
        #[ORM\Column(name: 'vote_closes_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $voteCloses,
        #[ORM\Column(name: 'seed', type: Types::STRING, length: RunningOrder::MAX_SEED, nullable: true)]
        public ?string $seed,
        #[ORM\Column(name: 'running_order', type: Types::TEXT, nullable: true)]
        public ?string $runningOrder,
        #[ORM\Column(name: 'order_published', type: Types::BOOLEAN)]
        public bool $orderPublished,
        #[ORM\Column(name: 'awards', type: Types::TEXT, nullable: true)]
        public ?string $awards,
        #[ORM\Column(name: 'revision', type: Types::INTEGER)]
        public int $revision,
    ) {
    }
}

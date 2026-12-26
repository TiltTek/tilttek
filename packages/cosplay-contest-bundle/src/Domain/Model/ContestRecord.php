<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Model;

use DateTimeImmutable;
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
final class ContestRecord
{
    public const string TABLE = 'tilttek_cosplay_contest_contest';

    /** An identifier as the library takes it: a contest, a division, an entry, a person. */
    public const int IDENTIFIER = 64;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'id', type: 'string', length: self::IDENTIFIER)]
        public readonly string $id,
        #[ORM\Column(name: 'name', type: 'string', length: Contest::MAX_NAME)]
        public readonly string $name,
        #[ORM\Column(name: 'opens_at', type: 'datetime_immutable')]
        public readonly DateTimeImmutable $opens,
        #[ORM\Column(name: 'closes_at', type: 'datetime_immutable')]
        public readonly DateTimeImmutable $closes,
        #[ORM\Column(name: 'entries_per_person', type: 'integer')]
        public readonly int $entriesPerPerson,
        #[ORM\Column(name: 'changeover_seconds', type: 'integer')]
        public readonly int $changeoverSeconds,
        #[ORM\Column(name: 'published', type: 'boolean')]
        public readonly bool $published,
        #[ORM\Column(name: 'best_in_show', type: 'boolean')]
        public readonly bool $bestInShow,
        #[ORM\Column(name: 'show_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $showAt,
        #[ORM\Column(name: 'judging_opens_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $judgingOpens,
        #[ORM\Column(name: 'judging_closes_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $judgingCloses,
        #[ORM\Column(name: 'vote_opens_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $voteOpens,
        #[ORM\Column(name: 'vote_closes_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $voteCloses,
        #[ORM\Column(name: 'seed', type: 'string', length: RunningOrder::MAX_SEED, nullable: true)]
        public readonly ?string $seed,
        #[ORM\Column(name: 'running_order', type: 'text', nullable: true)]
        public readonly ?string $runningOrder,
        #[ORM\Column(name: 'order_published', type: 'boolean')]
        public readonly bool $orderPublished,
        #[ORM\Column(name: 'awards', type: 'text', nullable: true)]
        public readonly ?string $awards,
        #[ORM\Column(name: 'revision', type: 'integer')]
        public readonly int $revision,
    ) {
    }
}

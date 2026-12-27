<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Result;

/**
 * The row of a play, without its seats. Its date is kept in UTC, to the second.
 *
 * The mapping gives the migrations their tables, and the application rows to read in DQL. `PlayStore` writes them by
 * statements that compare the version themselves, never through the entity manager: the entities are read only, and the
 * database gives the sequence whatever strategy the application prefers.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_play_log_play_id', columns: ['id'])]
#[ORM\Index(name: 'tilttek_play_log_play_recorder', columns: ['recorded_by', 'played_at'])]
#[ORM\Index(name: 'tilttek_play_log_play_group', columns: ['play_group', 'played_at'])]
final class PlayRecord
{
    public const string TABLE = 'tilttek_play_log_play';

    /** An identifier as the library takes it: a play, a game, a member, a group. */
    public const int IDENTIFIER = 128;

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq', type: 'integer')]
        public readonly int $seq,
        #[ORM\Column(name: 'id', type: 'string', length: self::IDENTIFIER)]
        public readonly string $id,
        #[ORM\Column(name: 'game', type: 'string', length: self::IDENTIFIER)]
        public readonly string $game,
        #[ORM\Column(name: 'recorded_by', type: 'string', length: self::IDENTIFIER)]
        public readonly string $recordedBy,
        #[ORM\Column(name: 'result', type: 'string', length: 32, enumType: Result::class)]
        public readonly Result $result,
        #[ORM\Column(name: 'played_at', type: 'datetime_immutable', nullable: true)]
        public readonly ?DateTimeImmutable $playedAt,
        #[ORM\Column(name: 'minutes', type: 'integer', nullable: true)]
        public readonly ?int $minutes,
        #[ORM\Column(name: 'play_group', type: 'string', length: self::IDENTIFIER, nullable: true)]
        public readonly ?string $group,
        #[ORM\Column(name: 'place', type: 'string', length: Play::MAX_PLACE, nullable: true)]
        public readonly ?string $place,
        #[ORM\Column(name: 'version', type: 'integer')]
        public readonly int $version,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Domain\Model;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Tilttek\GameNight\NightStatus;

/**
 * The row of a night, without its tables, its sign-ups nor its votes. Its dates are kept in UTC, to the second.
 *
 * The mapping gives the migrations their tables, and the application rows to read in DQL. `NightStore` writes them by
 * statements that compare the version themselves, never through the entity manager: the entities are read only, and the
 * database gives the sequence whatever strategy the application prefers.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_game_night_night_id', columns: ['id'])]
#[ORM\Index(name: 'tilttek_game_night_night_end', columns: ['status', 'ends_at'])]
#[ORM\Index(name: 'tilttek_game_night_night_host', columns: ['host', 'starts_at'])]
final class NightRecord
{
    public const string TABLE = 'tilttek_game_night_night';

    /** An identifier as the library takes it: a night, a venue, a table, a member, a game. */
    public const int IDENTIFIER = 128;

    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq', type: 'integer')]
        public readonly int $seq,
        #[ORM\Column(name: 'id', type: 'string', length: self::IDENTIFIER)]
        public readonly string $id,
        #[ORM\Column(name: 'starts_at', type: 'datetime_immutable')]
        public readonly DateTimeImmutable $startsAt,
        #[ORM\Column(name: 'ends_at', type: 'datetime_immutable')]
        public readonly DateTimeImmutable $endsAt,
        #[ORM\Column(name: 'venue', type: 'string', length: self::IDENTIFIER)]
        public readonly string $venue,
        #[ORM\Column(name: 'host', type: 'string', length: self::IDENTIFIER)]
        public readonly string $host,
        #[ORM\Column(name: 'status', type: 'string', length: 32, enumType: NightStatus::class)]
        public readonly NightStatus $status,
        #[ORM\Column(name: 'version', type: 'integer')]
        public readonly int $version,
    ) {
    }
}

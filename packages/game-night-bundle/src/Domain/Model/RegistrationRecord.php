<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\GameNight\RegistrationStatus;

/**
 * The row of a member signed up for a night, with their vote. The positions give the order members signed up in, and may
 * skip numbers. A guest is a yes or a no, and nothing else.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_game_night_registration_member', columns: ['member'])]
final class RegistrationRecord
{
    public const string TABLE = 'tilttek_game_night_registration';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'night', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly NightRecord $night,
        #[ORM\Id]
        #[ORM\Column(name: 'member', type: 'string', length: NightRecord::IDENTIFIER)]
        public readonly string $member,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'guest', type: 'boolean')]
        public readonly bool $guest,
        #[ORM\Column(name: 'status', type: 'string', length: 32, enumType: RegistrationStatus::class)]
        public readonly RegistrationStatus $status,
        #[ORM\Column(name: 'table_id', type: 'string', length: NightRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $tableId,
        #[ORM\Column(name: 'vote', type: 'string', length: NightRecord::IDENTIFIER, nullable: true)]
        public readonly ?string $vote,
    ) {
    }
}

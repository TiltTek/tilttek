<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\GameShelf\Copy;

/**
 * The row of a box on a shelf, at its position among the others.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_game_shelf_copy_game', columns: ['game'])]
final class CopyRecord
{
    public const string TABLE = 'tilttek_game_shelf_copy';

    /**
     * @param ?string $location private to the member
     * @param bool    $imported whether an import placed it: only such a copy moves when a collection is synchronized
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'shelf', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly ShelfRecord $shelf,
        #[ORM\Id]
        #[ORM\Column(name: 'copy_id', type: 'string', length: ShelfRecord::IDENTIFIER)]
        public readonly string $copyId,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'game', type: 'string', length: ShelfRecord::IDENTIFIER)]
        public readonly string $game,
        #[ORM\Column(name: 'owned', type: 'boolean')]
        public readonly bool $owned,
        #[ORM\Column(name: 'previously_owned', type: 'boolean')]
        public readonly bool $previouslyOwned,
        #[ORM\Column(name: 'preordered', type: 'boolean')]
        public readonly bool $preordered,
        #[ORM\Column(name: 'for_trade', type: 'boolean')]
        public readonly bool $forTrade,
        #[ORM\Column(name: 'edition', type: 'string', length: Copy::MAX_EDITION, nullable: true)]
        public readonly ?string $edition,
        #[ORM\Column(name: 'location', type: 'string', length: Copy::MAX_LOCATION, nullable: true)]
        public readonly ?string $location,
        #[ORM\Column(name: 'bringable', type: 'boolean')]
        public readonly bool $bringable,
        #[ORM\Column(name: 'imported', type: 'boolean')]
        public readonly bool $imported,
    ) {
    }
}

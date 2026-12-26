<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\GameShelf\Visibility;

/**
 * The row of a member's shelf: who sees it, without its copies, its wishes nor its notes.
 *
 * The mapping gives the migrations their tables, and the application rows to read in DQL. `ShelfStore` writes them by
 * statements that compare the version themselves, never through the entity manager: the entities are read only, and the
 * database gives the sequence whatever strategy the application prefers.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\UniqueConstraint(name: 'tilttek_game_shelf_shelf_member', columns: ['member'])]
final class ShelfRecord
{
    public const string TABLE = 'tilttek_game_shelf_shelf';

    /** An identifier as the library takes it: a member, a copy, a game. */
    public const int IDENTIFIER = 128;

    /**
     * @param bool $nights whether the member shows the games they can bring at the game nights, whatever the visibility
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'IDENTITY')]
        #[ORM\Column(name: 'seq', type: 'integer')]
        public readonly int $seq,
        #[ORM\Column(name: 'member', type: 'string', length: self::IDENTIFIER)]
        public readonly string $member,
        #[ORM\Column(name: 'shelf_visibility', type: 'string', length: 16, enumType: Visibility::class)]
        public readonly Visibility $shelfVisibility,
        #[ORM\Column(name: 'wishlist_visibility', type: 'string', length: 16, enumType: Visibility::class)]
        public readonly Visibility $wishlistVisibility,
        #[ORM\Column(name: 'nights', type: 'boolean')]
        public readonly bool $nights,
        #[ORM\Column(name: 'version', type: 'integer')]
        public readonly int $version,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Tilttek\GameShelf\WishLevel;

/**
 * The row of a game a member wishes, at its position in their own order.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_game_shelf_wish_game', columns: ['game'])]
final class WishRecord
{
    public const string TABLE = 'tilttek_game_shelf_wish';

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'shelf', referencedColumnName: 'seq', onDelete: 'CASCADE')]
        public readonly ShelfRecord $shelf,
        #[ORM\Id]
        #[ORM\Column(name: 'game', type: 'string', length: ShelfRecord::IDENTIFIER)]
        public readonly string $game,
        #[ORM\Column(name: 'position', type: 'integer')]
        public readonly int $position,
        #[ORM\Column(name: 'wishlist', type: 'boolean')]
        public readonly bool $wishlist,
        #[ORM\Column(name: 'want_to_buy', type: 'boolean')]
        public readonly bool $wantToBuy,
        #[ORM\Column(name: 'want_in_trade', type: 'boolean')]
        public readonly bool $wantInTrade,
        #[ORM\Column(name: 'want_to_play', type: 'boolean')]
        public readonly bool $wantToPlay,
        #[ORM\Column(name: 'level', type: 'smallint', nullable: true, enumType: WishLevel::class)]
        public readonly ?WishLevel $level,
    ) {
    }
}

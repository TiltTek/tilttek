<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The row of what a member keeps of a game for themselves: private, whatever the visibility of the shelf.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: self::TABLE)]
final class NoteRecord
{
    public const string TABLE = 'tilttek_game_shelf_note';

    /**
     * @param ?string $tags separated by ";", which a tag never holds
     */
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
        #[ORM\Column(name: 'rating', type: 'smallint', nullable: true)]
        public readonly ?int $rating,
        #[ORM\Column(name: 'comment', type: 'text', nullable: true)]
        public readonly ?string $comment,
        #[ORM\Column(name: 'tags', type: 'text', nullable: true)]
        public readonly ?string $tags,
        #[ORM\Column(name: 'plays', type: 'integer')]
        public readonly int $plays,
    ) {
    }
}

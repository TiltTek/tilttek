<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Phil\Resource\ResourceReference;

/**
 * The cursor of a table's tower: the last position given to one of its drops, and the generation of its topic, which
 * grows each time a viewer loses access so that the subscriptions given before no longer receive anything. A store
 * advances it atomically: two drops of one table never share a position, and an erased drop's is never given again.
 */
#[ORM\Entity]
#[ORM\Table(name: self::TABLE)]
final class TowerCursor
{
    public const string TABLE = 'tilttek_dice_tower_cursor';

    public const string LAST_POSITION = 'last_position';

    public const string GENERATION = 'generation';

    private function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'tower_table', length: 320)]
        private readonly string $table,
        #[ORM\Column(name: self::LAST_POSITION)]
        private readonly int $lastPosition,
        #[ORM\Column(name: self::GENERATION)]
        private readonly int $generation,
    ) {
    }

    public static function of(ResourceReference $table, int $lastPosition = 0, int $generation = 0): self
    {
        return new self($table->toString(), $lastPosition, $generation);
    }

    public function lastPosition(): int
    {
        return $this->lastPosition;
    }

    public function generation(): int
    {
        return $this->generation;
    }

    /**
     * The cursor with the next position given.
     */
    public function advanced(): self
    {
        return new self($this->table, $this->lastPosition + 1, $this->generation);
    }

    /**
     * The cursor with the next generation of the topic.
     */
    public function renewed(): self
    {
        return new self($this->table, $this->lastPosition, $this->generation + 1);
    }
}

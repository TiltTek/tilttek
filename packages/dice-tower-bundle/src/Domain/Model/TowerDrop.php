<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Domain\Model;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Phil\Resource\ResourceReference;

/**
 * A roll dropped in a table's tower: its place in the order of that tower, the table, the identifier of the roll in the
 * journal of the dice, who rolled it — an opaque reference the application gives, or nobody — and when it was dropped.
 * The roll itself, its expression and its result, stays in the journal: the tower keeps only where it falls.
 */
#[ORM\Entity]
#[ORM\Table(name: self::TABLE)]
#[ORM\Index(name: 'tilttek_dice_tower_roller', columns: ['roller'])]
final class TowerDrop
{
    public const string TABLE = 'tilttek_dice_tower_drop';

    private function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'tower_table', length: 320)]
        private readonly string $table,
        #[ORM\Id]
        #[ORM\Column(name: 'position')]
        private readonly int $position,
        #[ORM\Column(name: 'roll', length: 32)]
        private readonly string $roll,
        #[ORM\Column(name: 'roller', length: 320, nullable: true)]
        private readonly ?string $roller,
        #[ORM\Column(name: 'dropped_at', type: 'datetime_utc_immutable')]
        private readonly DateTimeImmutable $droppedAt,
    ) {
    }

    /**
     * @param int $position the place the table's cursor gave the drop
     */
    public static function drop(ResourceReference $table, int $position, string $roll, ?ResourceReference $roller, DateTimeImmutable $at): self
    {
        return new self($table->toString(), $position, $roll, $roller?->toString(), $at->setTimezone(new DateTimeZone('UTC')));
    }

    /**
     * The place of the drop in the order of its table's tower, from 1: a later drop has a greater position. Positions
     * are counted per table so that a viewer learns nothing of the activity of the other tables (T-95).
     */
    public function position(): int
    {
        return $this->position;
    }

    public function table(): ResourceReference
    {
        return ResourceReference::fromString($this->table);
    }

    public function roll(): string
    {
        return $this->roll;
    }

    public function roller(): ?ResourceReference
    {
        return null === $this->roller ? null : ResourceReference::fromString($this->roller);
    }

    /**
     * When the roll was dropped, in UTC.
     */
    public function droppedAt(): DateTimeImmutable
    {
        return $this->droppedAt;
    }
}

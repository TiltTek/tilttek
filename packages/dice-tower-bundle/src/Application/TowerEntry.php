<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * A roll as the tower shows it to everyone at the table: its position, the table, the identifier of the roll in the
 * journal, the reference of who rolled it, when it was rolled, the summary of its result, and when it fell in the
 * tower, which may be long after. It carries identifiers and the result only: the application turns a roller's
 * reference into a name where it shows one.
 *
 * @phpstan-import-type Instruction from RollSummary
 */
final readonly class TowerEntry
{
    public DateTimeImmutable $droppedAt;

    /**
     * @param list<Instruction>  $results
     * @param ?DateTimeImmutable $droppedAt when the roll fell in the tower; when it was rolled by default
     */
    public function __construct(
        public int $position,
        public string $table,
        public string $roll,
        public ?string $roller,
        public DateTimeImmutable $rolledAt,
        public array $results,
        ?DateTimeImmutable $droppedAt = null,
    ) {
        $this->droppedAt = $droppedAt ?? $rolledAt;
    }

    public static function of(TowerDrop $drop, RecordedRoll $roll): self
    {
        return new self($drop->position(), $drop->table()->toString(), $roll->id(), $drop->roller()?->toString(), $roll->rolledAt(), RollSummary::of($roll->result()), $drop->droppedAt());
    }

    /**
     * The totals of the instructions, null for one that gave a text or a list.
     *
     * @return list<?int>
     */
    public function totals(): array
    {
        return array_map(static fn (array $result): ?int => $result['total'], $this->results);
    }

    /**
     * What a subscriber receives, as JSON.
     *
     * @return array{position: int, table: string, roll: string, roller: ?string, rolled_at: string, dropped_at: string, results: list<Instruction>}
     */
    public function toArray(): array
    {
        return [
            'position' => $this->position,
            'table' => $this->table,
            'roll' => $this->roll,
            'roller' => $this->roller,
            'rolled_at' => $this->rolledAt->format(DateTimeInterface::ATOM),
            'dropped_at' => $this->droppedAt->format(DateTimeInterface::ATOM),
            'results' => $this->results,
        ];
    }
}

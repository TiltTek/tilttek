<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application;

use InvalidArgumentException;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use RoundingMode;
use Tilttek\Dice\Exception\CannotRoll;
use Tilttek\Dice\Exception\InvalidExpression;
use Tilttek\Dice\Exception\LimitExceeded;
use Tilttek\DiceBundle\Application\DiceRolls;
use Tilttek\DiceBundle\Application\Exception\UnknownRoll;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceBundle\Domain\Repository\RecordedRollRepository;
use Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;

/**
 * The shared dice tower of each table: every roll dropped in it is seen by everyone at the table, in order. The rolls
 * are those of the journal of the dice; the tower keeps where each fell, pushes each new entry to the table's viewers
 * and hands it to the relays. What a viewer missed is read again from the log, by position: nothing is kept between
 * two requests.
 */
final readonly class DiceTower
{
    public const int HISTORY = 20;

    public const int MAX_HISTORY = 200;

    public function __construct(
        private TowerDropRepository $drops,
        private RecordedRollRepository $rolls,
        private DiceRolls $dice,
        private ClockInterface $clock,
        private TowerPublisher $publisher = new NoTowerPublisher(),
        private TowerRelays $relays = new TowerRelays(),
        private int $history = self::HISTORY,
    ) {
        if ($history < 1 || $history > self::MAX_HISTORY) {
            throw new InvalidArgumentException(\sprintf('A tower shows 1 to %d entries at once; %d is out of range.', self::MAX_HISTORY, $history));
        }
    }

    /**
     * Rolls an expression in the journal, owned by the roller, and drops it in the table's tower.
     *
     * @throws InvalidExpression
     * @throws LimitExceeded
     * @throws CannotRoll
     */
    public function roll(ResourceReference $table, string $expression, ?ResourceReference $roller = null, ?string $locale = null, RoundingMode $rounding = RoundingMode::NegativeInfinity): TowerEntry
    {
        $roll = $this->dice->rollReplayable($expression, $roller, $locale, $rounding);

        return $this->place($table, $roll, $roller);
    }

    /**
     * Drops a roll of the journal in the table's tower.
     *
     * @throws UnknownRoll when the journal holds no roll with this identifier
     */
    public function drop(ResourceReference $table, string $roll, ?ResourceReference $roller = null): TowerEntry
    {
        $recorded = $this->rolls->get($roll) ?? throw UnknownRoll::withId($roll);

        return $this->place($table, $recorded, $roller);
    }

    /**
     * The entries of a table's tower, the earliest first: the last ones, or those after a position — what a viewer
     * missed —, as many as the history at most. A roll erased from the journal since is left out and takes no place.
     *
     * @return list<TowerEntry>
     */
    public function entries(ResourceReference $table, ?int $after = null): array
    {
        return null === $after ? $this->latest($table) : $this->after($table, $after)->entries;
    }

    /**
     * The entries after a position, as many as the history at most, and whether others follow them.
     */
    public function after(ResourceReference $table, int $position): TowerPage
    {
        // One more than the page tells whether others follow.
        $limit = $this->history + 1;
        $entries = [];

        do {
            $drops = $this->drops->after($table, $position, $limit);
            $entries = [...$entries, ...$this->readAll($drops)];
            $position = array_last($drops)?->position() ?? $position;
        } while (\count($drops) === $limit && \count($entries) < $limit);

        return new TowerPage(\array_slice($entries, 0, $this->history), \count($entries) > $this->history);
    }

    public function entry(ResourceReference $table, int $position): ?TowerEntry
    {
        $drop = $this->drops->at($table, $position);

        return $drop instanceof TowerDrop ? $this->read($drop) : null;
    }

    /**
     * Erases a person's drops from every tower, when the person is erased; their rolls are erased from the journal of
     * the dice by its own `eraseOwner()`.
     */
    public function eraseRoller(ResourceReference $roller): int
    {
        return $this->drops->eraseRoller($roller);
    }

    /**
     * Renews the topic of the table's tower, when a viewer loses access to the table: the subscriptions given before
     * receive nothing more, and the viewers still allowed are told to subscribe again — `TableAccess` decides who gets
     * the new one.
     */
    public function renew(ResourceReference $table): void
    {
        $this->publisher->renewed($table, $this->drops->renew($table) - 1);
    }

    private function place(ResourceReference $table, RecordedRoll $roll, ?ResourceReference $roller): TowerEntry
    {
        $entry = TowerEntry::of($this->drops->append($table, $roll->id(), $roller, $this->clock->now()), $roll);
        $this->publisher->publish($entry);
        $this->relays->dispatch($entry);

        return $entry;
    }

    /**
     * The last entries, read twice as far back each time erased rolls leave too few of them.
     *
     * @return list<TowerEntry>
     */
    private function latest(ResourceReference $table): array
    {
        $limit = $this->history;

        while (true) {
            $drops = $this->drops->latest($table, $limit);
            $entries = $this->readAll($drops);

            if (\count($drops) < $limit || \count($entries) >= $this->history) {
                return \array_slice($entries, -$this->history);
            }

            $limit *= 2;
        }
    }

    /**
     * @param list<TowerDrop> $drops
     *
     * @return array<int, TowerEntry>
     */
    private function readAll(array $drops): array
    {
        return array_filter(array_map($this->read(...), $drops));
    }

    private function read(TowerDrop $drop): ?TowerEntry
    {
        $roll = $this->rolls->get($drop->roll());

        return $roll instanceof RecordedRoll ? TowerEntry::of($drop, $roll) : null;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Contract\SignalStore;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;

/**
 * The signals in memory, for tests and for a process that keeps nothing.
 */
final class InMemorySignalStore implements SignalStore
{
    /** @var array<string, array<string, Signal>> by table, then identifier, in the order they were added */
    private array $signals = [];

    #[Override]
    public function add(Signal $signal): void
    {
        $this->signals[$signal->table->toString()][$signal->id] = $signal;
    }

    #[Override]
    public function acknowledge(ResourceReference $table, string $id, DateTimeImmutable $at): ?Signal
    {
        $signal = $this->signals[$table->toString()][$id] ?? null;

        if (null === $signal || $signal->isAcknowledged()) {
            return null;
        }

        return $this->signals[$table->toString()][$id] = $signal->acknowledge($at);
    }

    #[Override]
    public function lastCheckIn(ResourceReference $table): ?Signal
    {
        return array_find(array_reverse($this->ordered($table)), static fn (Signal $signal): bool => SignalKind::CheckIn === $signal->kind);
    }

    #[Override]
    public function countAnswers(ResourceReference $table, string $checkIn): array
    {
        $counts = [];

        foreach ($this->signals[$table->toString()] ?? [] as $signal) {
            if ($checkIn === $signal->checkIn) {
                $counts[$signal->kind->value] = ($counts[$signal->kind->value] ?? 0) + 1;
            }
        }

        return $counts;
    }

    #[Override]
    public function recent(ResourceReference $table, ?DateTimeImmutable $after = null, int $limit = 100, ?Audience $audience = null): array
    {
        $signals = array_values(array_filter(
            $this->ordered($table),
            static fn (Signal $signal): bool => (!$after instanceof DateTimeImmutable || $signal->raisedAt > $after) && (!$audience instanceof Audience || $audience === $signal->audience),
        ));

        return \array_slice($signals, -$limit);
    }

    #[Override]
    public function unacknowledged(ResourceReference $table, int $limit, ?string $after = null): array
    {
        $rank = array_find_key($this->ordered($table), static fn (Signal $signal): bool => $signal->id === $after);

        return \array_slice(array_filter($this->waiting($table), static fn (int $each): bool => null === $rank || $each > $rank, \ARRAY_FILTER_USE_KEY), 0, $limit);
    }

    #[Override]
    public function countUnacknowledged(ResourceReference $table): int
    {
        return \count($this->waiting($table));
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        $found = [];

        foreach ($this->signals as $signals) {
            foreach ($signals as $signal) {
                if ($signal->raisedBy?->equals($participant) ?? false) {
                    $found[] = $signal;
                }
            }
        }

        return $found;
    }

    #[Override]
    public function forgetParticipant(ResourceReference $participant): int
    {
        $forgotten = 0;

        foreach ($this->ofParticipant($participant) as $signal) {
            $this->signals[$signal->table->toString()][$signal->id] = $signal->anonymous();
            ++$forgotten;
        }

        return $forgotten;
    }

    #[Override]
    public function purge(DateTimeImmutable $before): int
    {
        $purged = 0;

        foreach ($this->signals as $table => $signals) {
            $kept = array_filter($signals, static fn (Signal $signal): bool => $signal->raisedAt >= $before);
            $purged += \count($signals) - \count($kept);
            $this->signals[$table] = $kept;
        }

        return $purged;
    }

    /**
     * @return array<int, Signal> the table's alerts not seen yet, by their rank among its signals
     */
    private function waiting(ResourceReference $table): array
    {
        return array_filter($this->ordered($table), static fn (Signal $signal): bool => $signal->kind->isAlert() && !$signal->isAcknowledged());
    }

    /**
     * @return list<Signal> the table's signals in the order they were raised; two of the same moment keep the order
     *                      they were added in
     */
    private function ordered(ResourceReference $table): array
    {
        $signals = array_values($this->signals[$table->toString()] ?? []);
        usort($signals, static fn (Signal $a, Signal $b): int => $a->raisedAt <=> $b->raisedAt);

        return $signals;
    }
}

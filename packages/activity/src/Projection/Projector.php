<?php

declare(strict_types=1);

namespace Tilttek\Activity\Projection;

use Closure;
use DateTimeImmutable;
use Tilttek\Activity\Contract\OutOfPlay;
use Tilttek\Activity\Contract\ProjectionLock;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Log\ActivityLog;

/**
 * Hands each projection the entries of the journal it has not seen, and replays the journal into it when a rule
 * changes.
 *
 * The checkpoint moves after each batch, so a failure loses at most one batch, handed again on the next run. Entries
 * the projection's filter leaves out move the checkpoint too: a projection that reads one verb does not scan the
 * same thousand entries of another verb on every run.
 *
 * A rebuild stopped halfway stays marked in the checkpoints, and the next catch-up takes it up: where it stopped once
 * the projection was reset, from the reset otherwise.
 *
 * The entries of a member out of play are not handed to it; the checkpoint moves past them.
 *
 * Two runs of the same projection at the same time would apply the same entries twice: the lock keeps them apart. It
 * does not cover a transaction the application holds open around the gesture, which commits after the lock is released:
 * `apply()` tolerates a repeat all the same.
 */
final readonly class Projector
{
    public function __construct(
        private ActivityLog $log,
        private Checkpoints $checkpoints,
        private int $batchSize = 500,
        private ?OutOfPlay $outOfPlay = null,
        private ProjectionLock $lock = new NoProjectionLock(),
    ) {
        if ($batchSize < 1) {
            throw InvalidActivity::because(\sprintf('A batch holds at least one entry; %d is not a batch size.', $batchSize));
        }
    }

    /**
     * Hands the projection the entries after its checkpoint, once the rebuild left unfinished is, if there is one.
     * While another run holds the projection's lock, it applies nothing: that run takes up what is left.
     *
     * @return int how many entries it applied
     */
    public function catchUp(Projection $projection): int
    {
        $applied = 0;

        do {
            $run = $this->lock->hold($projection->name(), false, fn (Closure $refresh): int => $this->proceed($projection, $refresh));
            $applied += $run ?? 0;
            // The catch-ups turned away while this run held the lock left it their entries.
        } while (null !== $run && $this->lag($projection) > 0);

        return $applied;
    }

    /**
     * Resets the projection from `since` on — entirely when `since` is null — and hands it the activities of that
     * period again, from the start of the journal; the entries it had not seen yet, such as a cancellation waiting, are
     * handed to it whatever their date. The start is the earlier one when a rebuild left unfinished had forgotten more.
     * It waits for the run that holds the projection's lock.
     *
     * @return int how many entries it applied
     */
    public function rebuild(Projection $projection, ?DateTimeImmutable $since = null): int
    {
        $applied = $this->lock->hold($projection->name(), true, function (Closure $refresh) use ($projection, $since): int {
            $mark = new RebuildMark($this->checkpoints, $projection->name());
            // The replay hands the activities from that second on: a reset from a fraction of it would leave some applied.
            $start = $mark->begin($since?->setMicrosecond(0), $this->checkpoints->position($projection->name()), $this->log->lastPosition());

            return $this->replay($projection, $mark, $start, $refresh);
        });

        // The catch-ups turned away meanwhile left it their entries.
        return ($applied ?? 0) + $this->catchUp($projection);
    }

    /**
     * Whether the projection has not seen the entry at the position: its checkpoint is before it.
     */
    public function behind(Projection $projection, int $position): bool
    {
        return $this->checkpoints->position($projection->name()) < $position;
    }

    /**
     * How many positions the journal goes past the projection's checkpoint: at most that many entries are left, those
     * erased and those its filter leaves out included.
     */
    public function lag(Projection $projection): int
    {
        return max(0, $this->log->lastPosition() - $this->checkpoints->position($projection->name()));
    }

    /**
     * @param Closure(): void $refresh
     */
    private function proceed(Projection $projection, Closure $refresh): int
    {
        $mark = new RebuildMark($this->checkpoints, $projection->name());

        if ($mark->isPending()) {
            return $this->replay($projection, $mark, $mark->since(), $refresh);
        }

        return $this->run($projection, $projection->filter(), $refresh);
    }

    /**
     * @param Closure(): void $refresh
     */
    private function replay(Projection $projection, RebuildMark $mark, ?DateTimeImmutable $since, Closure $refresh): int
    {
        if (!$mark->isReset()) {
            // Before the reset: a reset that is not followed by its replay must show as a lag.
            $this->checkpoints->save($projection->name(), 0);
            $projection->reset($since);
            $mark->reset();
            $refresh();
        }

        $filter = $projection->filter();

        // The later of the two starts: a projection that reads from a date on never reads earlier.
        if ($since instanceof DateTimeImmutable) {
            $filter = $filter->since(max($filter->since ?? $since, $since));
        }

        $applied = $this->run($projection, $filter, $refresh, $mark->end());
        $mark->clear();

        if ($projection instanceof ReplayedProjection) {
            $projection->replayed();
        }

        // What the projection had not seen is no part of the period: an older activity cancelled meanwhile counts.
        return $applied + $this->run($projection, $projection->filter(), $refresh);
    }

    /**
     * Hands the projection the entries after its checkpoint, up to the position when one is given.
     *
     * @param Closure(): void $refresh keeps the lock longer, after each batch
     */
    private function run(Projection $projection, Filter $filter, Closure $refresh, ?int $until = null): int
    {
        $name = $projection->name();
        $after = $this->checkpoints->position($name);
        $end = $until ?? $this->log->lastPosition();
        $applied = 0;

        do {
            $entries = array_filter(
                $this->log->read($after, $this->batchSize, $filter),
                static fn (Entry $entry): bool => $entry->position <= ($until ?? \PHP_INT_MAX),
            );
            $full = \count($entries) === $this->batchSize;

            foreach ($entries as $entry) {
                $after = $entry->position;

                if ($this->outOfPlay?->excludes($entry->activity->member) ?? false) {
                    continue;
                }

                $projection->apply($entry);
                ++$applied;
            }

            // A short batch is the last: the checkpoint then moves to the end of the journal as it was when the run
            // began, past the entries the filter left out.
            $this->checkpoints->save($name, $full ? $after : max($after, $end));
            $refresh();
        } while ($full);

        return $applied;
    }
}

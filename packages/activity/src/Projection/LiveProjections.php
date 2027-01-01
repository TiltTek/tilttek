<?php

declare(strict_types=1);

namespace Tilttek\Activity\Projection;

use Closure;
use Override;
use Throwable;
use Tilttek\Activity\Contract\ResumableObserver;
use Tilttek\Activity\Entry;

/**
 * Keeps the projections up to date as the journal is written: each new entry catches up every projection whose
 * filter reads it, in the same process. If a projection fails, the entry stays recorded and the projection's
 * checkpoint stays before it, so the next catch-up hands it again: the same request repeated under the same key —
 * whose entry is then already there — catches up the projections still before it, as does the next entry or a
 * scheduled catch-up. The other projections are caught up all the same; the first failure comes through after them.
 */
final readonly class LiveProjections implements ResumableObserver
{
    public function __construct(
        private Projector $projector,
        private Projections $projections,
    ) {
    }

    #[Override]
    public function appended(Entry $entry): void
    {
        $this->catchUp($entry, static fn (Projection $projection): bool => true);
    }

    #[Override]
    public function resume(Entry $entry): void
    {
        $this->catchUp($entry, fn (Projection $projection): bool => $this->projector->behind($projection, $entry->position));
    }

    /**
     * @param Closure(Projection): bool $due
     */
    private function catchUp(Entry $entry, Closure $due): void
    {
        $failure = null;

        foreach ($this->projections->all() as $projection) {
            try {
                if ($projection->filter()->matches($entry->activity) && $due($projection)) {
                    $this->projector->catchUp($projection);
                }
            } catch (Throwable $throwable) {
                $failure ??= $throwable;
            }
        }

        if ($failure instanceof Throwable) {
            throw $failure;
        }
    }
}

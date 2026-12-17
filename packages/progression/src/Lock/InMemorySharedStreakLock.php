<?php

declare(strict_types=1);

namespace Tilttek\Progression\Lock;

use Closure;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Contract\SharedStreakLock;

/**
 * The lock of one process: it keeps invitations apart inside the process that holds it, and refuses the work of a
 * member whose work is still running in it, since a process cannot wait for itself. An application served by several
 * processes gives `SymfonySharedStreakLock` on a store they share instead.
 *
 * Every lock taken is released when its work ends: nothing is left from one request to the next.
 */
final class InMemorySharedStreakLock implements SharedStreakLock
{
    /**
     * @var array<string, true>
     */
    private array $held = [];

    #[Override]
    public function hold(array $members, Closure $work): mixed
    {
        $names = array_map(static fn (ResourceReference $member): string => $member->toString(), $members);

        foreach ($names as $name) {
            if (isset($this->held[$name])) {
                throw new LogicException(\sprintf('The shared streaks of "%s" are already being changed in this process.', $name));
            }
        }

        $this->held += array_fill_keys($names, true);

        try {
            return $work();
        } finally {
            $this->held = array_diff_key($this->held, array_flip($names));
        }
    }
}

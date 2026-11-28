<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Lock;

use Closure;
use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Kudos\Contract\GiverLock;

/**
 * The lock of one process: it keeps gifts apart inside the process that holds it, and refuses a gift for a giver
 * whose work is still running in it, since a process cannot wait for itself. An application served by several
 * processes gives `SymfonyGiverLock` on a store they share instead.
 *
 * Every lock taken is released when its work ends: nothing is left from one request to the next.
 */
final class InMemoryGiverLock implements GiverLock
{
    /**
     * @var array<string, bool>
     */
    private array $held = [];

    #[Override]
    public function hold(ResourceReference $giver, Closure $work): mixed
    {
        $name = $giver->toString();

        if ($this->held[$name] ?? false) {
            throw new LogicException(\sprintf('The thanks of "%s" are already being given in this process.', $name));
        }

        $this->held[$name] = true;

        try {
            return $work();
        } finally {
            unset($this->held[$name]);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Contract;

/**
 * Where the notices owed to the observers are kept, by the key of the thanks: written before the thanks, cleared once
 * every observer took them, so that an observer that fails is told again. It holds keys only; the event is made again
 * from the journal.
 *
 * The request that makes up for a failure usually runs in another process: an application served by several of them
 * keeps the notices in a store they share, its database for instance.
 */
interface KudosNotices
{
    /**
     * Keeps a notice for these thanks; kept already, it stays.
     */
    public function keep(string $key): void;

    public function isDue(string $key): bool;

    /**
     * Forgets the notice of these thanks, if any.
     */
    public function clear(string $key): void;
}

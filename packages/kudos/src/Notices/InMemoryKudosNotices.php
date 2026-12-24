<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Notices;

use Override;
use Tilttek\Kudos\Contract\KudosNotices;

/**
 * The notices kept in memory, for tests and for an application of one long-running process: a notice is lost with the
 * process that holds it.
 */
final class InMemoryKudosNotices implements KudosNotices
{
    /**
     * @var array<string, string> the keys, by themselves
     */
    private array $due = [];

    #[Override]
    public function keep(string $key): void
    {
        $this->due[$key] = $key;
    }

    #[Override]
    public function isDue(string $key): bool
    {
        return isset($this->due[$key]);
    }

    #[Override]
    public function clear(string $key): void
    {
        unset($this->due[$key]);
    }
}

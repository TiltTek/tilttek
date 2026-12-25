<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Doctrine;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Store\InMemorySessionStore;

/**
 * The contract is that of the library: its own store keeps it too.
 */
#[CoversNothing]
final class InMemorySessionStoreTest extends SessionStoreTestCase
{
    #[Override]
    protected function store(): SessionStore
    {
        return new InMemorySessionStore();
    }
}

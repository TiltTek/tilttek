<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\GameNight\Store\InMemoryNightStore;

/**
 * The store of the library keeps the same contract, so that a test of an application may use it.
 */
#[CoversNothing]
final class InMemoryNightStoreTest extends NightStoreTestCase
{
    #[Override]
    protected function store(): InMemoryNightStore
    {
        return new InMemoryNightStore();
    }
}

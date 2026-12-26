<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\PlayLog\Store\InMemoryPlayStore;

/**
 * The contract itself, on the store of the library.
 */
#[CoversNothing]
final class InMemoryPlayStoreTest extends PlayStoreTestCase
{
    #[Override]
    protected function store(): InMemoryPlayStore
    {
        return new InMemoryPlayStore();
    }
}

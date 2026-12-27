<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\Store\InMemoryShelfStore;

/**
 * The contract itself: the store of the library keeps it as well.
 */
#[CoversNothing]
final class InMemoryShelfStoreTest extends ShelfStoreTestCase
{
    #[Override]
    protected function store(): ShelfStore
    {
        return new InMemoryShelfStore();
    }
}

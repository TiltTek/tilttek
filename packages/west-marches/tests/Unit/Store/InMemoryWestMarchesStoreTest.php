<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit\Store;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;

#[CoversClass(InMemoryWestMarchesStore::class)]
final class InMemoryWestMarchesStoreTest extends WestMarchesStoreContractTestCase
{
    #[Override]
    protected function emptyStore(): WestMarchesStoreInterface
    {
        return new InMemoryWestMarchesStore();
    }
}

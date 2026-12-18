<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;

#[CoversClass(InMemoryTallyStore::class)]
final class InMemoryTallyStoreTest extends TallyStoreTestCase
{
    #[Override]
    protected function store(): TallyStore
    {
        return new InMemoryTallyStore();
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit\Store;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\LegacyCampaign\Contract\LegacyCampaignStoreInterface;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

#[CoversClass(InMemoryLegacyCampaignStore::class)]
final class InMemoryLegacyCampaignStoreTest extends LegacyCampaignStoreContractTestCase
{
    #[Override]
    protected function store(): LegacyCampaignStoreInterface
    {
        return new InMemoryLegacyCampaignStore();
    }
}

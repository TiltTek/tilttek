<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit\Fixture;

use Override;
use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Contract\WikiStoreInterface;
use Tilttek\CampaignWiki\Page;
use Tilttek\CampaignWiki\Store\InMemoryWikiStore;

/**
 * A store that hands every call to a store in memory: a test overrides the call it bends.
 */
abstract class DelegatingWikiStore implements WikiStoreInterface
{
    private readonly InMemoryWikiStore $inner;

    public function __construct()
    {
        $this->inner = new InMemoryWikiStore();
    }

    #[Override]
    public function page(string $id): ?Page
    {
        return $this->inner->page($id);
    }

    #[Override]
    public function pages(string $campaign): array
    {
        return $this->inner->pages($campaign);
    }

    #[Override]
    public function countPages(string $campaign): int
    {
        return $this->inner->countPages($campaign);
    }

    #[Override]
    public function pagesNamed(string $campaign, array $keys): array
    {
        return $this->inner->pagesNamed($campaign, $keys);
    }

    #[Override]
    public function pagesMentioning(string $campaign, array $keys): array
    {
        return $this->inner->pagesMentioning($campaign, $keys);
    }

    #[Override]
    public function save(Page $page): Page
    {
        return $this->inner->save($page);
    }

    #[Override]
    public function delete(Page $page): void
    {
        $this->inner->delete($page);
    }

    #[Override]
    public function appearances(string $page): array
    {
        return $this->inner->appearances($page);
    }

    #[Override]
    public function addAppearance(string $page, Appearance $appearance): bool
    {
        return $this->inner->addAppearance($page, $appearance);
    }

    #[Override]
    public function removeAppearance(string $page, string $kind, string $reference): bool
    {
        return $this->inner->removeAppearance($page, $kind, $reference);
    }
}

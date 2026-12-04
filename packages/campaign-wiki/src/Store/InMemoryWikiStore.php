<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Store;

use Override;
use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Contract\WikiStoreInterface;
use Tilttek\CampaignWiki\Exception\WikiConflict;
use Tilttek\CampaignWiki\Page;

/**
 * The pages and their appearances in memory, for tests: they last as long as the object.
 */
final class InMemoryWikiStore implements WikiStoreInterface
{
    /** @var array<string, Page> by identifier, in the order first kept */
    private array $pages = [];

    /** @var array<string, array<string, string>> the page holding each name key, by campaign */
    private array $names = [];

    /** @var array<string, array<string, array<string, true>>> the pages mentioning each name key, by campaign */
    private array $mentions = [];

    /** @var array<string, list<Appearance>> by page */
    private array $appearances = [];

    #[Override]
    public function page(string $id): ?Page
    {
        return $this->pages[$id] ?? null;
    }

    #[Override]
    public function pages(string $campaign): array
    {
        return array_values(array_filter($this->pages, static fn (Page $page): bool => $page->campaign === $campaign));
    }

    #[Override]
    public function countPages(string $campaign): int
    {
        return \count($this->pages($campaign));
    }

    #[Override]
    public function pagesNamed(string $campaign, array $keys): array
    {
        $named = [];

        foreach ($keys as $key) {
            $id = $this->names[$campaign][$key] ?? null;

            if (null !== $id) {
                $named[$key] = $this->pages[$id];
            }
        }

        return $named;
    }

    #[Override]
    public function pagesMentioning(string $campaign, array $keys): array
    {
        $ids = [];

        foreach ($keys as $key) {
            $ids += $this->mentions[$campaign][$key] ?? [];
        }

        return array_values(array_filter($this->pages, static fn (Page $page): bool => isset($ids[$page->id])));
    }

    #[Override]
    public function save(Page $page): Page
    {
        $held = $this->pages[$page->id] ?? null;

        if ($page->version !== ($held->version ?? 0) || (null !== $held && $held->campaign !== $page->campaign)) {
            throw WikiConflict::page($page->id);
        }

        $keys = $page->nameKeys();
        foreach ($keys as $key) {
            $holder = $this->names[$page->campaign][$key] ?? $page->id;

            if ($holder !== $page->id) {
                throw WikiConflict::name($key, $page->campaign);
            }
        }

        $this->forget($page->campaign, $page->id);
        foreach ($keys as $key) {
            $this->names[$page->campaign][$key] = $page->id;
        }

        foreach ($page->mentionKeys() as $key) {
            $this->mentions[$page->campaign][$key][$page->id] = true;
        }

        return $this->pages[$page->id] = $page->with(version: $page->version + 1);
    }

    #[Override]
    public function delete(Page $page): void
    {
        if ($page->version !== ($this->pages[$page->id]->version ?? null)) {
            throw WikiConflict::page($page->id);
        }

        $this->forget($page->campaign, $page->id);
        unset($this->pages[$page->id], $this->appearances[$page->id]);
    }

    #[Override]
    public function appearances(string $page): array
    {
        return $this->appearances[$page] ?? [];
    }

    #[Override]
    public function addAppearance(string $page, Appearance $appearance): bool
    {
        if (array_any($this->appearances($page), static fn (Appearance $held): bool => $held->sameAs($appearance))) {
            return false;
        }

        $this->appearances[$page][] = $appearance;

        return true;
    }

    #[Override]
    public function removeAppearance(string $page, string $kind, string $reference): bool
    {
        $held = $this->appearances($page);
        $kept = array_values(array_filter($held, static fn (Appearance $appearance): bool => $appearance->kind !== $kind || $appearance->reference !== $reference));
        $this->appearances[$page] = $kept;

        return \count($kept) < \count($held);
    }

    private function forget(string $campaign, string $page): void
    {
        $this->names[$campaign] = array_filter($this->names[$campaign] ?? [], static fn (string $holder): bool => $holder !== $page);

        foreach (($this->pages[$page] ?? null)?->mentionKeys() ?? [] as $key) {
            unset($this->mentions[$campaign][$key][$page]);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Contract;

use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Exception\WikiConflict;
use Tilttek\CampaignWiki\Page;

/**
 * Keeps the pages of the wikis, each at a version, with the keys of their names unique in their campaign, and where
 * each page appears.
 */
interface WikiStoreInterface
{
    /**
     * The page, or null when none has the identifier.
     */
    public function page(string $id): ?Page;

    /**
     * The pages of the campaign, in the order they were first kept.
     *
     * @return list<Page>
     */
    public function pages(string $campaign): array;

    /**
     * How many pages the campaign holds.
     */
    public function countPages(string $campaign): int;

    /**
     * The pages of the campaign holding one of the name keys, by key; a key no page holds is left out.
     *
     * @param list<string> $keys
     *
     * @return array<string, Page>
     */
    public function pagesNamed(string $campaign, array $keys): array;

    /**
     * The pages of the campaign whose blocks mention one of the name keys, in the order they were first kept.
     *
     * @param list<string> $keys
     *
     * @return list<Page>
     */
    public function pagesMentioning(string $campaign, array $keys): array;

    /**
     * Keeps the page at the next version, and returns it. A page at version 0 is new; any other is kept only when the
     * store holds it at that version.
     *
     * @throws WikiConflict when the page is new and the store has one of its identifier, the store holds it at another
     *                      version, or another page of its campaign holds one of its name keys; nothing is kept
     */
    public function save(Page $page): Page;

    /**
     * Erases the page and its appearances, when the store holds it at its version.
     *
     * @throws WikiConflict when the store holds it at another version, or not at all; nothing is erased
     */
    public function delete(Page $page): void;

    /**
     * Where the page appears, in the order kept.
     *
     * @return list<Appearance>
     */
    public function appearances(string $page): array;

    /**
     * Keeps the appearance of the page; false when one of the same kind and reference is kept already, which stays.
     */
    public function addAppearance(string $page, Appearance $appearance): bool;

    /**
     * Erases the appearance of the page of that kind and reference; true when there was one.
     */
    public function removeAppearance(string $page, string $kind, string $reference): bool;
}

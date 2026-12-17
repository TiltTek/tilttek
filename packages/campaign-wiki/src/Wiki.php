<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Contract\WikiObserverInterface;
use Tilttek\CampaignWiki\Contract\WikiStoreInterface;
use Tilttek\CampaignWiki\Event\AppearanceAdded;
use Tilttek\CampaignWiki\Event\AppearanceRemoved;
use Tilttek\CampaignWiki\Event\PageChanged;
use Tilttek\CampaignWiki\Event\PageCreated;
use Tilttek\CampaignWiki\Event\PageRemoved;
use Tilttek\CampaignWiki\Event\WikiEventInterface;
use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Exception\PageNotFound;
use Tilttek\CampaignWiki\Exception\WikiConflict;
use Tilttek\CampaignWiki\Exception\WikiRefused;
use Tilttek\CampaignWiki\Internal\Name;
use Tilttek\PlayerKnowledge\Exception\SecretNotFound;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * The wiki of a campaign: pages that describe its world, linked to each other by name, their blocks or the whole page
 * hidden behind secrets of the campaign's knowledge; read by one reader at a time — the game master, a character, a
 * player — through a snapshot of what that reader knows, so that a page shows nothing its reader never learned.
 *
 * Each change reads what it needs, checks it, keeps it and tells the observer once; a change that changes nothing keeps
 * and tells nothing. Who may write — the game master, a player given a page — is the application's to check before
 * calling. The service keeps no state between calls.
 */
final readonly class Wiki
{
    /** The most pages a campaign holds. */
    public const int MAX_PAGES = 10_000;

    /** The most appearances a page holds. */
    public const int MAX_APPEARANCES = 1_000;

    public function __construct(
        private WikiStoreInterface $store,
        private Knowledge $knowledge,
        private ?WikiObserverInterface $observer = null,
    ) {
    }

    /**
     * Creates a page without blocks.
     *
     * @param list<string> $aliases
     *
     * @throws InvalidWiki  when an identifier or a name is out of its shape
     * @throws WikiRefused  when another page of the campaign holds one of its names, the secret is not one of the
     *                      campaign, or the campaign holds 10 000 pages already
     * @throws WikiConflict when a page has the identifier
     */
    public function create(string $id, string $campaign, string $title, PageKind $kind = PageKind::Other, array $aliases = [], ?string $secret = null): Page
    {
        $page = new Page($id, $campaign, $title, $kind, $aliases, [], $secret);

        if ($this->store->countPages($campaign) >= self::MAX_PAGES) {
            throw WikiRefused::because(\sprintf('The campaign %s holds %d pages already.', $campaign, self::MAX_PAGES));
        }

        $this->checkNames($page);
        $this->checkSecret($campaign, $secret);
        $kept = $this->store->save($page);
        $this->tell(new PageCreated($id, $campaign));

        return $kept;
    }

    /**
     * @throws PageNotFound when no page has the identifier
     */
    public function page(string $id): Page
    {
        return $this->store->page($id) ?? throw PageNotFound::page($id);
    }

    /**
     * The pages of the campaign, in the order they were created, secret ones included: what the game master edits.
     *
     * @return list<Page>
     */
    public function pages(string $campaign): array
    {
        return $this->store->pages($campaign);
    }

    /**
     * Renames the page, gives it other names or says what it describes; a value left null is kept.
     *
     * @param int               $version the version the change was made on
     * @param list<string>|null $aliases
     *
     * @throws InvalidWiki  when a name is out of its shape
     * @throws PageNotFound when no page has the identifier
     * @throws WikiRefused  when another page of the campaign holds one of its names
     * @throws WikiConflict when the page changed since the version
     */
    public function rename(string $id, int $version, ?string $title = null, ?array $aliases = null, ?PageKind $kind = null): Page
    {
        $page = $this->current($id, $version);
        $changed = $page->with(title: $title, kind: $kind, aliases: $aliases);

        if ($changed->title === $page->title && $changed->kind === $page->kind && $changed->aliases === $page->aliases) {
            return $page;
        }

        $this->checkNames($changed);

        return $this->change($changed);
    }

    /**
     * Writes the blocks of the page, in their order, in place of those it held.
     *
     * @param int         $version the version the blocks were written on
     * @param list<Block> $blocks
     *
     * @throws InvalidWiki  when two blocks share an identifier, or the page would hold more than 200
     * @throws PageNotFound when no page has the identifier
     * @throws WikiRefused  when a block is hidden behind a secret that is not one of the campaign
     * @throws WikiConflict when the page changed since the version
     */
    public function write(string $id, int $version, array $blocks): Page
    {
        $page = $this->current($id, $version);
        $changed = $page->with(blocks: $blocks);

        if (\count($blocks) === \count($page->blocks) && array_all($blocks, static fn (Block $block, int $at): bool => $block->equals($page->blocks[$at]))) {
            return $page;
        }

        foreach ($blocks as $block) {
            $this->checkSecret($page->campaign, $block->secret);
        }

        return $this->change($changed);
    }

    /**
     * Hides the whole page behind a secret, or shows it to every reader with null.
     *
     * @throws PageNotFound when no page has the identifier
     * @throws WikiRefused  when the secret is not one of the campaign
     * @throws WikiConflict when the page changed since the version
     */
    public function hide(string $id, int $version, ?string $secret): Page
    {
        $page = $this->current($id, $version);

        if ($secret === $page->secret) {
            return $page;
        }

        $changed = $page->with(secret: $secret, withoutSecret: null === $secret);
        $this->checkSecret($page->campaign, $secret);

        return $this->change($changed);
    }

    /**
     * Erases the page and its appearances; its mentions in other pages are left as names no page holds.
     *
     * @throws PageNotFound when no page has the identifier
     * @throws WikiConflict when the page changed since the version
     */
    public function remove(string $id, int $version): void
    {
        $page = $this->current($id, $version);
        $this->store->delete($page);
        $this->tell(new PageRemoved($id, $page->campaign));
    }

    /**
     * Notes that the page appears somewhere; true when it was not noted already, false when it was, the appearance kept
     * as it was.
     *
     * @throws PageNotFound when no page has the identifier
     * @throws WikiRefused  when the secret is not one of the campaign, or the page holds 1 000 appearances already
     */
    public function appear(string $id, Appearance $appearance): bool
    {
        $page = $this->page($id);
        $held = $this->store->appearances($id);

        if (array_any($held, static fn (Appearance $kept): bool => $kept->sameAs($appearance))) {
            return false;
        }

        if (\count($held) >= self::MAX_APPEARANCES) {
            throw WikiRefused::because(\sprintf('The page %s holds %d appearances already.', $id, self::MAX_APPEARANCES));
        }

        $this->checkSecret($page->campaign, $appearance->secret);

        if (!$this->store->addAppearance($id, $appearance)) {
            return false;
        }

        $this->tell(new AppearanceAdded($id, $page->campaign, $appearance->kind, $appearance->reference));

        return true;
    }

    /**
     * Takes back where the page appeared; true when it was noted.
     *
     * @throws PageNotFound when no page has the identifier
     */
    public function disappear(string $id, string $kind, string $reference): bool
    {
        $page = $this->page($id);

        if (!$this->store->removeAppearance($id, $kind, $reference)) {
            return false;
        }

        $this->tell(new AppearanceRemoved($id, $page->campaign, $kind, $reference));

        return true;
    }

    /**
     * The page as the reader of the snapshot sees it: the blocks whose secret the reader knows, each mention a link to a
     * page the reader sees, plain text otherwise, or, for the game master, a name no page holds yet.
     *
     * @throws PageNotFound when no page has the identifier, it belongs to another campaign than the snapshot, or it is
     *                      hidden behind a secret the reader does not know
     */
    public function read(string $id, KnowledgeSnapshot $reader): PageView
    {
        return $this->view($this->visible($id, $reader), $reader);
    }

    /**
     * The pages of the campaign the reader sees, in the order they were created.
     *
     * @return list<PageLink>
     */
    public function index(string $campaign, KnowledgeSnapshot $reader): array
    {
        if ($campaign !== $reader->campaign) {
            return [];
        }

        return array_values(array_map(
            PageLink::to(...),
            array_filter($this->store->pages($campaign), static fn (Page $page): bool => self::sees($reader, $page->secret)),
        ));
    }

    /**
     * The page the name leads to, when the reader sees it; null otherwise, whether no page holds the name or the reader
     * may not know the page.
     */
    public function resolve(string $campaign, string $name, KnowledgeSnapshot $reader): ?PageLink
    {
        if ($campaign !== $reader->campaign || 1 !== preg_match('//u', $name)) {
            return null;
        }

        $key = Name::key($name);
        $page = $this->store->pagesNamed($campaign, [$key])[$key] ?? null;

        return null !== $page && self::sees($reader, $page->secret) ? PageLink::to($page) : null;
    }

    /**
     * The pages that mention the page in a block the reader sees, in the order they were created; the page itself left
     * out.
     *
     * @return list<PageLink>
     *
     * @throws PageNotFound when the reader may not read the page
     */
    public function mentionedIn(string $id, KnowledgeSnapshot $reader): array
    {
        $page = $this->visible($id, $reader);
        $keys = array_flip($page->nameKeys());
        $links = [];

        foreach ($this->store->pagesMentioning($page->campaign, $page->nameKeys()) as $other) {
            if ($other->id === $page->id || !self::sees($reader, $other->secret)) {
                continue;
            }

            $seen = array_any(
                $other->blocks,
                static fn (Block $block): bool => self::sees($reader, $block->secret)
                    && array_any($block->mentionKeys(), static fn (string $key): bool => isset($keys[$key])),
            );

            if ($seen) {
                $links[] = PageLink::to($other);
            }
        }

        return $links;
    }

    /**
     * Where the page appears, as far as the reader sees, in the order noted.
     *
     * @return list<Appearance>
     *
     * @throws PageNotFound when the reader may not read the page
     */
    public function appearances(string $id, KnowledgeSnapshot $reader): array
    {
        $this->visible($id, $reader);

        return array_values(array_filter(
            $this->store->appearances($id),
            static fn (Appearance $appearance): bool => self::sees($reader, $appearance->secret),
        ));
    }

    /**
     * Every page of the campaign the reader sees, as the reader sees it, in the order they were created: the whole wiki
     * of the game master, or what a player may take home.
     *
     * @return list<PageView>
     */
    public function export(string $campaign, KnowledgeSnapshot $reader): array
    {
        if ($campaign !== $reader->campaign) {
            return [];
        }

        $views = [];

        foreach ($this->store->pages($campaign) as $page) {
            if (self::sees($reader, $page->secret)) {
                $views[] = $this->view($page, $reader);
            }
        }

        return $views;
    }

    private function view(Page $page, KnowledgeSnapshot $reader): PageView
    {
        $blocks = array_values(array_filter($page->blocks, static fn (Block $block): bool => self::sees($reader, $block->secret)));
        $keys = [];

        foreach ($blocks as $block) {
            foreach ($block->mentionKeys() as $key) {
                $keys[$key] = $key;
            }
        }

        $targets = [] === $keys ? [] : $this->store->pagesNamed($page->campaign, array_values($keys));
        $views = [];

        foreach ($blocks as $block) {
            $segments = [];

            foreach ($block->parts() as $part) {
                if (\is_string($part)) {
                    $segments[] = Segment::text($part);

                    continue;
                }

                $target = $targets[$part->key] ?? null;
                $segments[] = match (true) {
                    null !== $target && self::sees($reader, $target->secret) => Segment::link($part->label, $target->id),
                    null === $target && $reader->everything => Segment::wanted($part->label),
                    default => Segment::text($part->label),
                };
            }

            $views[] = new BlockView($block->id, $segments, $block->secret);
        }

        return new PageView($page->id, $page->campaign, $page->title, $page->kind, $page->aliases, $views, $page->secret);
    }

    private static function sees(KnowledgeSnapshot $reader, ?string $secret): bool
    {
        return null === $secret || $reader->knows($secret);
    }

    /**
     * @throws PageNotFound when the reader may not read the page
     */
    private function visible(string $id, KnowledgeSnapshot $reader): Page
    {
        $page = $this->store->page($id);

        if (!$page instanceof Page || $page->campaign !== $reader->campaign || !self::sees($reader, $page->secret)) {
            throw PageNotFound::page($id);
        }

        return $page;
    }

    /**
     * @throws PageNotFound when no page has the identifier
     * @throws WikiConflict when the page changed since the version
     */
    private function current(string $id, int $version): Page
    {
        $page = $this->page($id);

        if ($page->version !== $version) {
            throw WikiConflict::page($id);
        }

        return $page;
    }

    private function change(Page $page): Page
    {
        $kept = $this->store->save($page);
        $this->tell(new PageChanged($page->id, $page->campaign));

        return $kept;
    }

    /**
     * The refusal leaves out the holder: the caller may not be allowed to know a secret page's identifier.
     *
     * @throws WikiRefused when another page of the campaign holds one of the names
     */
    private function checkNames(Page $page): void
    {
        foreach ($this->store->pagesNamed($page->campaign, $page->nameKeys()) as $key => $holder) {
            if ($holder->id !== $page->id) {
                // The same words whoever holds the name: a secret page is neither named nor told apart.
                throw WikiRefused::because(\sprintf('The name "%s" is unavailable in the campaign.', $key));
            }
        }
    }

    /**
     * @throws WikiRefused when the secret is not one of the campaign
     */
    private function checkSecret(string $campaign, ?string $secret): void
    {
        if (null === $secret) {
            return;
        }

        try {
            $held = $this->knowledge->secret($secret);
        } catch (SecretNotFound) {
            $held = null;
        }

        if ($held?->campaign !== $campaign) {
            throw WikiRefused::because(\sprintf('The secret %s is not one of the campaign %s.', $secret, $campaign));
        }
    }

    private function tell(WikiEventInterface $event): void
    {
        $this->observer?->notify($event);
    }
}

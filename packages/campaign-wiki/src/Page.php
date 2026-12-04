<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Identifier;
use Tilttek\CampaignWiki\Internal\Name;
use Tilttek\CampaignWiki\Internal\Text;

/**
 * A page of a campaign's wiki: its title and its other names, what it describes, its blocks in their order, and the
 * secret that hides the whole page, or none. A page is kept at a version, raised at each save.
 */
final readonly class Page
{
    /** The most other names a page holds. */
    public const int MAX_ALIASES = 16;

    /** The most blocks a page holds. */
    public const int MAX_BLOCKS = 200;

    /**
     * @param list<string> $aliases its other names, each 1 to 150 characters, by which a mention finds it too
     * @param list<Block>  $blocks  its blocks, in their order, each of its own identifier
     * @param string|null  $secret  the secret a reader must know to know the page exists, or null for every reader
     *
     * @throws InvalidWiki when an identifier, a name or a block is out of its shape, two names read the same, two blocks
     *                     share an identifier, a bound is passed or the version is negative
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $title,
        public PageKind $kind = PageKind::Other,
        public array $aliases = [],
        public array $blocks = [],
        public ?string $secret = null,
        public int $version = 0,
    ) {
        Identifier::check($id, 'a page');
        Identifier::check($campaign, 'a campaign');
        Text::name($title, 'the title of a page');

        if (\count($aliases) > self::MAX_ALIASES) {
            throw InvalidWiki::because(\sprintf('A page holds %d other names at most.', self::MAX_ALIASES));
        }

        $keys = [Name::key($title) => true];
        foreach ($aliases as $alias) {
            $key = Name::key(Text::name($alias, 'another name of a page'));

            if (isset($keys[$key])) {
                throw InvalidWiki::because(\sprintf('The page %s holds the name "%s" twice.', $id, $alias));
            }

            $keys[$key] = true;
        }

        if (\count($blocks) > self::MAX_BLOCKS) {
            throw InvalidWiki::because(\sprintf('A page holds %d blocks at most.', self::MAX_BLOCKS));
        }

        $ids = [];
        foreach ($blocks as $block) {
            if (isset($ids[$block->id])) {
                throw InvalidWiki::because(\sprintf('The page %s holds the block %s twice.', $id, $block->id));
            }

            $ids[$block->id] = true;
        }

        if (null !== $secret) {
            Identifier::check($secret, 'a secret');
        }

        if ($version < 0) {
            throw InvalidWiki::because('The version of a page is 0 or more.');
        }
    }

    /**
     * Its title, then its other names.
     *
     * @return non-empty-list<string>
     */
    public function names(): array
    {
        return [$this->title, ...$this->aliases];
    }

    /**
     * The keys its names are compared by, its title's first.
     *
     * @return non-empty-list<string>
     */
    public function nameKeys(): array
    {
        return array_map(Name::key(...), $this->names());
    }

    /**
     * The keys of the names its blocks mention, each once.
     *
     * @return list<string>
     */
    public function mentionKeys(): array
    {
        $keys = [];

        foreach ($this->blocks as $block) {
            foreach ($block->mentionKeys() as $key) {
                $keys[$key] = $key;
            }
        }

        return array_values($keys);
    }

    /** The block of the identifier, or null. */
    public function block(string $id): ?Block
    {
        return array_find($this->blocks, static fn (Block $block): bool => $block->id === $id);
    }

    /**
     * A copy with the values given changed; a secret given as null is kept, and removed by $withoutSecret.
     *
     * @param list<string>|null $aliases
     * @param list<Block>|null  $blocks
     *
     * @throws InvalidWiki when a value is out of its shape
     */
    public function with(
        ?string $title = null,
        ?PageKind $kind = null,
        ?array $aliases = null,
        ?array $blocks = null,
        ?string $secret = null,
        bool $withoutSecret = false,
        ?int $version = null,
    ): self {
        return new self(
            $this->id,
            $this->campaign,
            $title ?? $this->title,
            $kind ?? $this->kind,
            $aliases ?? $this->aliases,
            $blocks ?? $this->blocks,
            $withoutSecret ? null : $secret ?? $this->secret,
            $version ?? $this->version,
        );
    }
}

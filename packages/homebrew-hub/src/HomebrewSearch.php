<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;

/**
 * What a member looks for on the hub: the homebrews of a game system, of a tag or of an author, the retired ones left
 * out unless asked, in an order, one page at a time.
 */
final readonly class HomebrewSearch
{
    /** The most homebrews of a page. */
    public const int MAX_LIMIT = 100;

    /** The furthest a search pages. */
    public const int MAX_OFFSET = 10_000;

    /**
     * @param ?string $system the identifier of the game system of the latest release
     * @param ?string $tag    a tag of the homebrew
     * @param ?string $author the identifier of its author
     *
     * @throws InvalidHomebrew when an identifier is not one, or the page is out of its bounds
     */
    public function __construct(
        public ?string $system = null,
        public ?string $tag = null,
        public ?string $author = null,
        public bool $includeRetired = false,
        public SearchOrder $order = SearchOrder::MostEndorsed,
        public int $limit = 20,
        public int $offset = 0,
    ) {
        if (null !== $system) {
            Identifier::check($system, 'a game system');
        }

        if (null !== $tag) {
            Identifier::check($tag, 'a tag', Draft::MAX_TAG);
        }

        if (null !== $author) {
            Identifier::check($author, 'an author');
        }

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw InvalidHomebrew::because(\sprintf('A search gives 1 to %d homebrews a page.', self::MAX_LIMIT));
        }

        if ($offset < 0 || $offset > self::MAX_OFFSET) {
            throw InvalidHomebrew::because(\sprintf('A search starts 0 to %d homebrews in.', self::MAX_OFFSET));
        }
    }

    /**
     * Whether the homebrew answers the search; the order and the page aside.
     */
    public function matches(Homebrew $homebrew): bool
    {
        return ($this->includeRetired || !$homebrew->isRetired())
            && (null === $this->system || $homebrew->latest()->system() === $this->system)
            && (null === $this->tag || \in_array($this->tag, $homebrew->tags, true))
            && (null === $this->author || $homebrew->author === $this->author);
    }

    /**
     * How the order of the search places two homebrews: negative when the first comes before.
     */
    public function compare(Homebrew $first, Homebrew $second): int
    {
        $endorsed = SearchOrder::MostEndorsed === $this->order ? $second->endorsements() <=> $first->endorsements() : 0;
        if (0 !== $endorsed) {
            return $endorsed;
        }

        $recent = $second->latest()->publishedAt() <=> $first->latest()->publishedAt();

        return 0 !== $recent ? $recent : $first->id <=> $second->id;
    }
}

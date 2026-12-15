<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use Tilttek\PlayerHandbook\Internal\Guard;

/**
 * A section of the handbook: a house rule, a page of the setting, a character option or a safety tool, its text as
 * the application took it from its source. The library keeps the text as given; rendering it is the application's.
 */
final readonly class Section
{
    public const int MAX_TITLE_BYTES = 200;

    public const int MAX_BODY_BYTES = 20_000;

    /** Its line endings are line feeds. */
    public string $body;

    public Audience $audience;

    /**
     * @param string           $key         the same from one edition to the next, so that a revised section is told from a new one
     * @param Audience|null    $audience    who reads it; the game master only when not given
     * @param Attribution|null $attribution where the text comes from, when it is not the table's own
     *
     * @throws Exception\InvalidHandbook when a value is out of its shape
     */
    public function __construct(
        public string $key,
        public SectionKind $kind,
        public string $title,
        string $body,
        ?Audience $audience = null,
        public ?Attribution $attribution = null,
    ) {
        Guard::identifier($key, 'a section');
        Guard::line($title, self::MAX_TITLE_BYTES, 'The title of a section');
        $this->body = Guard::text(str_replace(["\r\n", "\r"], "\n", $body), self::MAX_BODY_BYTES, 'The body of a section');
        $this->audience = $audience ?? Audience::gameMaster();
    }

    /** Whether a player reads the same in both: the kind, the title, the body and the attribution, whoever reads them. */
    public function readsAs(self $other): bool
    {
        return $this->kind === $other->kind
            && $this->title === $other->title
            && $this->body === $other->body
            && $this->attribution?->source === $other->attribution?->source
            && $this->attribution?->licence === $other->attribution?->licence;
    }

    public function isSameAs(self $other): bool
    {
        return $this->key === $other->key
            && $this->readsAs($other)
            && $this->audience->everyone === $other->audience->everyone
            && $this->audience->players === $other->audience->players;
    }
}

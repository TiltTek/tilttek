<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * What an entry is tied to elsewhere: a plot, a character, a page, named by a kind and an identifier, both chosen by the
 * application. Its text is `kind:id`.
 */
final readonly class Link
{
    /**
     * @throws InvalidLarpTimeline when the kind or the identifier is not an identifier
     */
    public function __construct(public string $kind, public string $id)
    {
        Text::identifier($kind, 'The kind of a link');
        Text::identifier($id, 'The identifier of a link');
    }

    /**
     * @throws InvalidLarpTimeline when the text is not `kind:id`
     */
    public static function fromString(string $text): self
    {
        $parts = explode(':', $text);

        if (2 !== \count($parts)) {
            throw InvalidLarpTimeline::because(\sprintf('A link is written "kind:id"; "%s" is not.', Text::shown($text)));
        }

        return new self($parts[0], $parts[1]);
    }

    public function toString(): string
    {
        return $this->kind.':'.$this->id;
    }
}

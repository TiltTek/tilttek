<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Tilttek\GmTips\Exception\InvalidTip;

/**
 * What the game master is facing: the moment of the session and the situations at hand.
 */
final readonly class Situation
{
    /** More would ask the advisor for everything at once. */
    public const int MAX_TAGS = 16;

    /** @var non-empty-list<string> */
    public array $tags;

    /**
     * @param array<array-key, string> $tags at least one; a repeated tag counts once
     */
    public function __construct(public Moment $moment, array $tags)
    {
        $tags = Guard::slugs($tags, 'A tag');

        if ([] === $tags || \count($tags) > self::MAX_TAGS) {
            throw InvalidTip::because(\sprintf('A situation has 1 to %d tags, not %d.', self::MAX_TAGS, \count($tags)));
        }

        $this->tags = $tags;
    }

    public static function at(Moment $moment, string $tag, string ...$tags): self
    {
        return new self($moment, [$tag, ...$tags]);
    }
}

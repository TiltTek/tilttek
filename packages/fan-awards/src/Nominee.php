<?php

declare(strict_types=1);

namespace Tilttek\FanAwards;

use Phil\Resource\ResourceReference;
use Tilttek\FanAwards\Exception\InvalidAward;

/**
 * A work, a person or a group put forward in a category: its key, the option of the ballots — 1 to 64 ASCII letters,
 * digits, "_" or "-", never `no-award`, which stands for "no award" —, its title — 1 to 200 characters of UTF-8 without
 * control characters nor surrounding spaces —, and the application's reference of what it names, if it has one.
 *
 * Its title is public from the moment it is proposed, whoever wrote it. Once withdrawn, only its key is left: the title
 * is empty and the reference null, and a page says "title withdrawn" in its own words.
 */
final readonly class Nominee
{
    /**
     * The option of a final ballot that stands for "no award".
     */
    public const string NO_AWARD = 'no-award';

    public const int MAX_TITLE_LENGTH = 200;

    public function __construct(
        public string $key,
        public string $title,
        public ?ResourceReference $reference = null,
        public bool $withdrawn = false,
    ) {
        if (1 !== preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $key) || self::NO_AWARD === strtolower($key)) {
            throw InvalidAward::because(\sprintf('A nominee key is 1 to 64 ASCII letters, digits, "_" or "-", and not "%s"; "%s" is not.', self::NO_AWARD, $key));
        }

        if ($withdrawn) {
            if ('' !== $title || $reference instanceof ResourceReference) {
                throw InvalidAward::because('A nominee whose title is withdrawn keeps neither title nor reference.');
            }

            return;
        }

        if (1 !== preg_match('/^\P{Cc}{1,200}\z/u', $title) || trim($title) !== $title) {
            throw InvalidAward::because(\sprintf('A nominee title is 1 to %d characters of UTF-8 without control characters nor surrounding spaces.', self::MAX_TITLE_LENGTH));
        }
    }

    /**
     * The nominee without what named it: the ballots, which hold its key, still count.
     */
    public function withoutTitle(): self
    {
        return new self($this->key, '', withdrawn: true);
    }
}

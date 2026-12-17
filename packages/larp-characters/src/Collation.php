<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Collator;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The order of names and texts in the language of a game: the Unicode collation of a locale, case ignored, accents
 * kept, and a missing text last.
 *
 * @internal
 */
final readonly class Collation
{
    private Collator $collator;

    /**
     * @throws InvalidLarpCharacters when the locale is not a well-formed BCP 47 tag
     */
    public function __construct(public string $locale)
    {
        if (1 !== preg_match('/^[A-Za-z]{2,8}(?:[-_][A-Za-z0-9]{1,8}){0,7}$/D', $locale)) {
            throw InvalidLarpCharacters::because(\sprintf('"%s" is not a locale such as "fr-CA" or "und".', Text::shown($locale)));
        }

        $collator = new Collator($locale);
        // The secondary strength tells "é" from "e" but not "É" from "é".
        $collator->setStrength(Collator::SECONDARY);

        $this->collator = $collator;
    }

    public function compare(?string $left, ?string $right): int
    {
        if (null === $left || null === $right) {
            return (null === $left) <=> (null === $right);
        }

        $order = $this->collator->compare($left, $right);
        \assert(\is_int($order));

        return $order;
    }
}

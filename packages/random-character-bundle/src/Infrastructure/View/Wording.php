<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

use Tilttek\RpgSystems\Translations;

/**
 * A text of a system or of a table, with its language when it is not that of the page.
 */
final readonly class Wording
{
    /**
     * @param ?string $lang the language as the attribute `lang` writes it, `fr-CA`; null for that of the page
     */
    public function __construct(
        public string $text,
        public ?string $lang = null,
    ) {
    }

    /**
     * The text for a page in a locale; null when it has none.
     */
    public static function of(Translations $texts, string $locale): ?self
    {
        $text = $texts->in($locale);

        if (null === $text) {
            return null;
        }

        if ($texts->has($locale) || $texts->has(explode('_', $locale)[0])) {
            return new self($text);
        }

        return new self($text, self::tag($texts->has('en') ? 'en' : (string) array_first($texts->locales())));
    }

    /**
     * The attribute `lang` of a text written in one locale and shown on a page in another.
     */
    public static function language(string $locale, string $page): ?string
    {
        return self::tag($locale) === self::tag($page) ? null : self::tag($locale);
    }

    private static function tag(string $locale): string
    {
        return str_replace('_', '-', $locale);
    }
}

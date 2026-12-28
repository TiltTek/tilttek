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
        $locale = self::locale($locale);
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
     * The locale of a page as `tilttek/rpg-systems` writes its own, `fr` or `fr_CA`: `fr-CA` is `fr_CA`, and one it does
     * not write, such as `zh_Hans`, is its language alone.
     */
    public static function locale(string $page): string
    {
        if (1 === preg_match('/^([a-z]{2,3})[_-]([a-z]{2}|\d{3})$/Di', $page, $parts)) {
            return strtolower($parts[1]).'_'.strtoupper($parts[2]);
        }

        return 1 === preg_match('/^[a-z]{2,3}(?![a-z])/i', $page, $parts) ? strtolower($parts[0]) : 'en';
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

<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\TableSafety\SafetyTool;

/**
 * The checks a post and a search share on the values they turn into criteria of phil/listings.
 *
 * @internal
 */
final class Values
{
    public const int MAX_SYSTEMS = 8;

    public const int MAX_LANGUAGES = 8;

    /**
     * A key of tilttek/rpg-systems, or of a table template, that is also a choice of phil/listings, whose choices stop
     * at 64 characters.
     */
    private const string KEY = '/^[a-z0-9][a-z0-9._-]{0,63}$/D';

    /** A BCP 47 tag, case-folded: `fr`, `fr-ca`, `es-419`. */
    private const string LANGUAGE = '/^[a-z]{2,3}(?:-[a-z0-9]{2,8}){0,3}$/D';

    private function __construct()
    {
    }

    /**
     * @param list<string> $systems
     *
     * @return list<string> each key once, in the order given
     *
     * @throws InvalidPost
     */
    public static function systems(array $systems, int $min): array
    {
        $kept = [];

        foreach ($systems as $system) {
            if (1 !== preg_match(self::KEY, $system)) {
                throw InvalidPost::because(\sprintf('A game system is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "%s" is not one.', $system));
            }

            $kept[$system] = $system;
        }

        return array_values(self::bounded($kept, $min, self::MAX_SYSTEMS, 'game systems'));
    }

    /**
     * @throws InvalidPost
     */
    public static function templateKey(string $key): string
    {
        if (1 !== preg_match(self::KEY, $key)) {
            throw InvalidPost::because(\sprintf('A table template is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "%s" is not one.', $key));
        }

        return $key;
    }

    /**
     * @param list<string> $languages
     *
     * @return list<string> each tag once, case-folded with "-" between its parts, in the order given
     *
     * @throws InvalidPost
     */
    public static function languages(array $languages, int $min): array
    {
        $kept = [];

        foreach ($languages as $language) {
            $tag = strtolower(str_replace('_', '-', $language));

            if (1 !== preg_match(self::LANGUAGE, $tag)) {
                throw InvalidPost::because(\sprintf('A language is a BCP 47 tag such as "fr" or "fr-CA"; "%s" is not one.', $language));
            }

            $kept[$tag] = $tag;
        }

        return array_values(self::bounded($kept, $min, self::MAX_LANGUAGES, 'languages'));
    }

    /**
     * What a post lists and a search wants: each tag, and its base language, so that `fr-ca` and `fr` meet. Criteria are
     * compared exactly.
     *
     * @param list<string> $languages tags of {@see self::languages()}
     *
     * @return list<string> each choice once
     */
    public static function languageChoices(array $languages): array
    {
        $choices = [];

        foreach ($languages as $language) {
            $choices[] = $language;
            $choices[] = explode('-', $language, 2)[0];
        }

        return array_values(array_unique($choices));
    }

    /**
     * @param list<SafetyTool> $tools
     *
     * @return list<SafetyTool> each tool once, in the order given
     */
    public static function tools(array $tools): array
    {
        $kept = [];

        foreach ($tools as $tool) {
            $kept[$tool->value] = $tool;
        }

        return array_values($kept);
    }

    /**
     * @param list<SafetyTool> $tools
     *
     * @return list<string>
     */
    public static function toolValues(array $tools): array
    {
        return array_map(static fn (SafetyTool $tool): string => $tool->value, $tools);
    }

    /**
     * @template T
     *
     * @param array<string, T> $kept
     *
     * @return array<string, T>
     */
    private static function bounded(array $kept, int $min, int $max, string $what): array
    {
        if (\count($kept) < $min || \count($kept) > $max) {
            throw InvalidPost::because(\sprintf('A post or a search names %d to %d distinct %s.', $min, $max, $what));
        }

        return $kept;
    }
}

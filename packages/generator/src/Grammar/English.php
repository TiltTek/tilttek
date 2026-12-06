<?php

declare(strict_types=1);

namespace Tilttek\Generator\Grammar;

use Override;
use Symfony\Component\String\Inflector\EnglishInflector;

/**
 * The English rules: `a` and `an` by the sound of the next word (`an apple`, `a unicorn`, `an hour`), the articles, the
 * plural by the inflector of symfony/string, and no feminine form.
 */
final readonly class English implements Grammar
{
    private const array CONSONANT_SOUND = ['uni', 'use', 'usu', 'uti', 'ure', 'eu', 'ewe', 'one', 'once', 'ubi'];

    private const array VOWEL_SOUND = ['hour', 'honest', 'honor', 'honour', 'heir'];

    /**
     * The plurals the inflector of symfony/string gets wrong, or that a game wants: `dice`, not `dies`; `-man` that is not
     * a man; `-us` that is not Latin.
     */
    private const array PLURALS = [
        'bonus' => 'bonuses', 'caiman' => 'caimans', 'census' => 'censuses', 'chorus' => 'choruses', 'die' => 'dice',
        'german' => 'germans', 'human' => 'humans', 'mongoose' => 'mongooses', 'norman' => 'normans',
        'ottoman' => 'ottomans', 'roman' => 'romans', 'shaman' => 'shamans', 'talisman' => 'talismans',
        'virus' => 'viruses', 'walrus' => 'walruses',
    ];

    /**
     * The endings of the words in `-f` whose plural is in `-ves`; the inflector offers `-ves` beside `-fs` for every
     * other word in `-f` too — `beliefs`, `believes`.
     */
    private const array VES = ['calf', 'dwarf', 'elf', 'half', 'leaf', 'loaf', 'scarf', 'sheaf', 'thief', 'wharf', 'wolf'];

    private EnglishInflector $inflector;

    public function __construct()
    {
        $this->inflector = new EnglishInflector();
    }

    #[Override]
    public function elide(string $text): string
    {
        [$words, $gaps] = Words::split($text);

        foreach ($words as $index => $word) {
            $next = $words[$index + 1] ?? '';

            if ('' !== $next && !str_starts_with($next, self::KEEP) && \in_array(strtolower($word), ['a', 'an'], true)) {
                $words[$index] = Words::sameCase($this->startsWithVowelSound($next) ? 'an' : 'a', $word);
            }
        }

        return Words::glue($words, $gaps);
    }

    #[Override]
    public function article(string $word, ArticleKind $kind, Gender $gender, bool $plural): string
    {
        return match ($kind) {
            ArticleKind::Definite => 'the '.$word,
            ArticleKind::Indefinite => $plural ? $word : $this->elide('a '.$word),
            ArticleKind::Partitive => 'some '.$word,
            ArticleKind::Demonstrative => ($plural ? 'these ' : 'this ').$word,
        };
    }

    #[Override]
    public function feminine(string $word): string
    {
        return $word;
    }

    /**
     * The plural the inflector gives — its last when it gives several (`people`, `dwarves`, `indexes`), but its first,
     * in `-fs`, rather than `-ves` for a word that does not take it —, with `-es` where it adds a bare `s` after a hissing sound (`lens`,
     * `lenses`), written in the case of the word: `NPC`, `NPCs`; `Elf`, `Elves`; `MAN`, `MEN`.
     */
    #[Override]
    public function plural(string $word): string
    {
        $lower = strtolower($word);
        $plurals = isset(self::PLURALS[$lower]) ? [self::PLURALS[$lower]] : $this->inflector->pluralize($lower);
        $plural = $plurals[\count($plurals) - 1];

        if (str_ends_with($plural, 'ves') && !array_any(self::VES, static fn (string $ending): bool => str_ends_with($lower, $ending))) {
            $plural = $plurals[0];
        }

        if ($plural === $lower.'s' && 1 === preg_match('/(?:s|x|z|ch|sh)$/', $lower)) {
            $plural = $lower.'es';
        }

        return match (true) {
            str_starts_with($plural, $lower) => $word.substr($plural, \strlen($lower)),
            strtoupper($word) === $word => strtoupper($plural),
            default => Words::sameCase($plural, $word),
        };
    }

    #[Override]
    public function isPlural(int $count): bool
    {
        return 1 !== abs($count);
    }

    private function startsWithVowelSound(string $word): bool
    {
        $lower = strtolower($word);

        foreach (self::VOWEL_SOUND as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return true;
            }
        }

        foreach (self::CONSONANT_SOUND as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return false;
            }
        }

        return str_contains('aeiou', $lower[0]);
    }
}

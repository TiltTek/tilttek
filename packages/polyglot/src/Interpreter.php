<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * What each character gets of a message, from their skills, without changing the message.
 *
 * A word is got when its draw, from 0 to 99, is below the proficiency: the draw hashes the seed of the message and the
 * place of the word, so the same character sees the same words every time, and a higher proficiency gets every word a
 * lower one gets. A run of symbols takes the draw of the word that would stand there, without taking its place.
 */
final readonly class Interpreter
{
    /** A word, else a run of symbols, emoji or private-use characters, which could spell the message out. */
    private const string WORD_OR_SYMBOLS = '/(?<word>[\p{L}\p{M}\p{N}]++(?:[\'’\-][\p{L}\p{M}\p{N}]++)*+)|[\p{S}\p{Co}\x{200D}]++/u';

    private Obscurer $obscurer;

    public function __construct(?Obscurer $obscurer = null)
    {
        $this->obscurer = $obscurer ?? new GlyphObscurer();
    }

    /**
     * The version the character gets best — the message, or one of its translations when strictly better — rendered
     * with the words they do not get obscured. When they get none, a listener hears the original wording, and a
     * reader who knows its script sounds it out, transliterated.
     */
    public function understand(Message $message, LanguageSkills $skills): Comprehension
    {
        $best = $message;
        $bestProficiency = $this->proficiency($message, $skills);

        foreach ($message->translations as $translation) {
            $proficiency = $this->proficiency($translation, $skills);

            if ($proficiency > $bestProficiency) {
                [$best, $bestProficiency] = [$translation, $proficiency];
            }
        }

        $got = 0;
        $missed = 0;
        $symbolsMissed = false;
        $text = (string) preg_replace_callback(self::WORD_OR_SYMBOLS, function (array $match) use ($best, $bestProficiency, &$got, &$missed, &$symbolsMissed): string {
            $isWord = isset($match['word']);

            if ($this->draw($best->seed, $got + $missed) < $bestProficiency) {
                if ($isWord) {
                    ++$got;
                }

                return $match[0];
            }

            if ($isWord) {
                ++$missed;
            } else {
                $symbolsMissed = true;
            }

            return $this->obscurer->obscure($match[0], $best);
        }, $best->content);

        if (0 === $missed && !$symbolsMissed && $bestProficiency > 0) {
            return new Comprehension(Understanding::Full, $text, $best->language, $bestProficiency, $best !== $message);
        }

        if ($got > 0) {
            return new Comprehension(Understanding::Partial, $text, $best->language, $bestProficiency, $best !== $message);
        }

        return $this->withoutMeaning($message, $skills, $best, $bestProficiency, $text);
    }

    /**
     * @template K of array-key
     *
     * @param iterable<K, LanguageSkills> $audience the skills of each character, by the key the application knows them by
     *
     * @return array<K, Comprehension>
     */
    public function understandAll(Message $message, iterable $audience): array
    {
        $comprehensions = [];

        foreach ($audience as $key => $skills) {
            $comprehensions[$key] = $this->understand($message, $skills);
        }

        return $comprehensions;
    }

    private function proficiency(Message $message, LanguageSkills $skills): int
    {
        if (Medium::Speech === $message->medium) {
            return $skills->proficiency($message->language, Skill::Understand);
        }

        if (!$message->script instanceof Script || !$skills->knowsScript($message->script)) {
            return 0;
        }

        return $skills->proficiency($message->language, Skill::Read);
    }

    private function withoutMeaning(Message $message, LanguageSkills $skills, Message $best, int $proficiency, string $obscured): Comprehension
    {
        if (null !== $message->original) {
            if (Medium::Speech === $message->medium) {
                return new Comprehension(Understanding::SoundedOut, $message->original, $message->language, $this->proficiency($message, $skills), false);
            }

            if ($message->script instanceof Script && $skills->knowsScript($message->script)) {
                return new Comprehension(Understanding::SoundedOut, $message->script->transliterate($message->original), $message->language, $this->proficiency($message, $skills), false);
            }
        }

        return new Comprehension(Understanding::None, $obscured, $best->language, $proficiency, $best !== $message);
    }

    /**
     * From 0 to 99, the same for the same seed and place.
     */
    private function draw(string $seed, int $place): int
    {
        return hexdec(hash('xxh32', $seed."\0".$place)) % 100;
    }
}

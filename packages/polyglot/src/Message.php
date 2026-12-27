<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * Something said or written in a language of the game world. Its content is the meaning, in the language of the table;
 * its original, when given, the in-world wording, which a listener hears and a reader of its script sounds out without
 * understanding. The seed decides which words a partial proficiency gets: keep it with the message, so that a character
 * sees the same words every time.
 *
 * A message is server-side: send its audience the text of their comprehension, never the message.
 */
final readonly class Message
{
    /** The text is searched once for each of them. */
    public const int MAX_KNOWN_WORDS = 64;

    /**
     * @param list<self>   $translations
     * @param list<string> $knownWords
     */
    private function __construct(
        public string $content,
        public Language $language,
        public Medium $medium,
        public ?Script $script,
        public string $seed,
        public ?string $original = null,
        public array $translations = [],
        public array $knownWords = [],
    ) {
    }

    public static function spoken(string $content, Language $language, string $seed): self
    {
        return new self(Guard::text($content, 'The content of a message'), $language, Medium::Speech, null, Guard::name($seed, 'The seed of a message'));
    }

    /**
     * Written with the script given, else with the language's own.
     */
    public static function written(string $content, Language $language, string $seed, ?Script $script = null): self
    {
        $script ??= $language->script;

        if (!$script instanceof Script) {
            throw InvalidLanguage::because(\sprintf('The language "%s" has no script: name the one a message in it is written with.', $language->id));
        }

        return new self(Guard::text($content, 'The content of a message'), $language, Medium::Writing, $script, Guard::name($seed, 'The seed of a message'));
    }

    public function withOriginal(string $original): self
    {
        return new self($this->content, $this->language, $this->medium, $this->script, $this->seed, Guard::text($original, 'The original of a message'), $this->translations, $this->knownWords);
    }

    /**
     * A version of the message in another language, offered to whoever understands it better than the message itself:
     * the gloss of a scholar, the words of an interpreter.
     */
    public function withTranslation(self $translation): self
    {
        if ($translation->medium !== $this->medium) {
            throw InvalidLanguage::because('A translation reaches its audience the way the message does: both spoken or both written.');
        }

        return new self($this->content, $this->language, $this->medium, $this->script, $this->seed, $this->original, [...$this->translations, $translation], $this->knownWords);
    }

    /**
     * Words everyone gets whatever their skills, in the message and in its translations: a proper name, a well-known
     * cry. Each is a word or an expression, found as a whole and exactly as written, capitals included.
     */
    public function withKnownWords(string ...$words): self
    {
        $knownWords = $this->knownWords;

        foreach ($words as $word) {
            $knownWords[] = Guard::name($word, 'A known word');
        }

        $knownWords = array_values(array_unique($knownWords));

        if (\count($knownWords) > self::MAX_KNOWN_WORDS) {
            throw InvalidLanguage::because(\sprintf('A message has at most %d known words, not %d.', self::MAX_KNOWN_WORDS, \count($knownWords)));
        }

        return new self($this->content, $this->language, $this->medium, $this->script, $this->seed, $this->original, $this->translations, $knownWords);
    }
}

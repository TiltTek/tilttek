<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\SessionZero;

use Tilttek\TableSafety\Exception\InvalidAnswer;

/**
 * A participant's answers to the session zero, as `Template::answer()` accepted them: a text, an option or a list of
 * options, by question key. A question left empty has no entry. An answer to a question the game master wrote is kept
 * with its wording, which nothing else tells once the session zero has changed.
 */
final readonly class Answers
{
    /**
     * @param array<string, string|list<string>>                                      $answers by question key
     * @param array<string, array{prompt: string, options: array<array-key, string>}> $asked   the prompt of each question the game master wrote and the labels of the options chosen, by question key
     */
    public function __construct(
        private array $answers = [],
        private array $asked = [],
    ) {
    }

    public static function none(): self
    {
        return new self();
    }

    /**
     * @return string|list<string>|null
     */
    public function of(string $question): string|array|null
    {
        return $this->answers[$question] ?? null;
    }

    public function isEmpty(): bool
    {
        return [] === $this->answers;
    }

    /**
     * @return array<string, string|list<string>> by question key
     */
    public function toArray(): array
    {
        return $this->answers;
    }

    /**
     * The questions the game master wrote, as they were asked: the prompt and the labels of the options chosen. An answer
     * kept before the wording was has none.
     *
     * @return array<string, array{prompt: string, options: array<array-key, string>}> by question key
     */
    public function asked(): array
    {
        return $this->asked;
    }

    /**
     * What a store keeps: each answer, with the wording of its question when the game master wrote it.
     *
     * @return array<string, string|list<string>|array{answer: string|list<string>, prompt: string, options: array<array-key, string>}> by question key
     */
    public function toStored(): array
    {
        $stored = $this->answers;

        foreach ($this->asked as $question => $asked) {
            $stored[$question] = ['answer' => $this->answers[$question], ...$asked];
        }

        return $stored;
    }

    /**
     * Answers read back from storage, before a template checks them again.
     *
     * @param array<array-key, mixed> $stored what `toStored()` returned, or `toArray()` before the wording was kept
     */
    public static function fromArray(array $stored): self
    {
        $answers = [];
        $asked = [];

        foreach ($stored as $question => $answer) {
            $question = (string) $question;

            if (\is_array($answer) && \is_string($answer['prompt'] ?? null)) {
                $asked[$question] = ['prompt' => $answer['prompt'], 'options' => array_filter(\is_array($answer['options'] ?? null) ? $answer['options'] : [], is_string(...))];
                $answer = $answer['answer'] ?? null;
            }

            $answers[$question] = \is_string($answer) ? $answer : self::options($answer) ?? throw InvalidAnswer::because(\sprintf('The stored answer to "%s" is neither a text nor a list of options.', InvalidAnswer::excerpt($question)));
        }

        return new self($answers, $asked);
    }

    /**
     * @return list<string>|null
     */
    private static function options(mixed $answer): ?array
    {
        if (!\is_array($answer) || !array_is_list($answer)) {
            return null;
        }

        $options = [];

        foreach ($answer as $option) {
            if (!\is_string($option)) {
                return null;
            }

            $options[] = $option;
        }

        return $options;
    }
}

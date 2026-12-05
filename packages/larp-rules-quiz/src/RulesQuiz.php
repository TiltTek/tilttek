<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\Quiz\Exception\InvalidQuiz;
use Tilttek\Quiz\Question\Choice;
use Tilttek\Quiz\Question\MultipleChoiceQuestion;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

/**
 * The rules quiz of a game: a bank of questions, how many of them an attempt draws, and how many right answers pass.
 *
 * The version names the edition of the rules the quiz tests: a pass counts for that version only, so a new edition of
 * the rules asks every participant to pass again.
 */
final readonly class RulesQuiz
{
    public const int MOST_QUESTIONS = 500;

    public const int MOST_DRAWN = 100;

    private const array KEYS = ['rules_version', 'draw', 'pass_mark', 'questions'];

    private const array QUESTION_KEYS = ['topic', 'prompt', 'explanation', 'section', 'mandatory', 'choices', 'correct', 'truth', 'true_label', 'false_label'];

    /** @var array<string, RuleQuestion> */
    public array $questions;

    /** @var list<string> */
    public array $mandatory;

    /**
     * @param iterable<RuleQuestion> $questions
     *
     * @throws InvalidRulesQuiz
     */
    public function __construct(
        public string $id,
        public string $rulesVersion,
        iterable $questions,
        public int $draw,
        public int $passMark,
    ) {
        Identifier::check($id, 'rules quiz');
        Identifier::check($rulesVersion, 'version of the rules');
        $indexed = [];
        $mandatory = [];

        foreach ($questions as $question) {
            if (isset($indexed[$question->id()])) {
                throw InvalidRulesQuiz::because(\sprintf('Two questions of the rules quiz "%s" are "%s".', $id, $question->id()));
            }

            if (self::MOST_QUESTIONS === \count($indexed)) {
                throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" holds at most %d questions.', $id, self::MOST_QUESTIONS));
            }

            $indexed[$question->id()] = $question;

            if ($question->mandatory) {
                $mandatory[] = $question->id();
            }
        }

        $count = \count($indexed);

        if ($draw < 1 || $draw > min($count, self::MOST_DRAWN)) {
            throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" draws 1 to %d questions, and no more than it holds (%d); %d asked.', $id, self::MOST_DRAWN, $count, $draw));
        }

        if (\count($mandatory) > $draw) {
            throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" draws %d questions, fewer than its %d mandatory ones.', $id, $draw, \count($mandatory)));
        }

        if ($passMark < 1 || $passMark > $draw) {
            throw InvalidRulesQuiz::because(\sprintf('The pass mark of the rules quiz "%s" is 1 to %d right answers; %d asked.', $id, $draw, $passMark));
        }

        $this->questions = $indexed;
        $this->mandatory = $mandatory;
    }

    /**
     * Reads a rules quiz as a configuration holds it:
     *
     *     ['rules_version' => '2027', 'draw' => 10, 'pass_mark' => 8, 'questions' => [
     *         'stop-word' => ['topic' => 'safety', 'prompt' => 'What stops the game at once?',
     *             'choices' => ['cut' => 'Saying "cut"', 'pause' => 'Raising a hand'], 'correct' => 'cut',
     *             'explanation' => 'Anyone may say "cut": the game stops around them.', 'section' => 'safety.calls',
     *             'mandatory' => true],
     *         'night-fight' => ['topic' => 'combat', 'prompt' => 'Fighting is allowed after dark.', 'truth' => false,
     *             'explanation' => 'No fighting after dark, for safety.'],
     *     ]]
     *
     * A question with one right choice takes `correct` as a string, with several as a list, all of them needed; a
     * question of true or false takes `truth`. A key the library does not know is refused, so a typing error does
     * not pass silently.
     *
     * @param array<mixed> $definition
     *
     * @throws InvalidRulesQuiz
     */
    public static function fromArray(string $id, array $definition): self
    {
        self::refuseUnknown($definition, self::KEYS, \sprintf('The rules quiz "%s"', $id));
        $questions = $definition['questions'] ?? null;

        if (!\is_array($questions) || [] === $questions) {
            throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" has a list of questions.', $id));
        }

        if (\count($questions) > self::MOST_QUESTIONS) {
            throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" holds at most %d questions.', $id, self::MOST_QUESTIONS));
        }

        $read = [];

        foreach ($questions as $question => $fields) {
            $read[] = self::readQuestion((string) $question, $fields);
        }

        return new self(
            $id,
            self::string($definition, 'rules_version', \sprintf('The rules quiz "%s"', $id)),
            $read,
            self::integer($definition, 'draw', $id),
            self::integer($definition, 'pass_mark', $id),
        );
    }

    /**
     * @throws InvalidRulesQuiz when the quiz holds no question of this identifier
     */
    public function question(string $id): RuleQuestion
    {
        return $this->questions[$id] ?? throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" holds no question "%s".', $this->id, $id));
    }

    public function has(string $id): bool
    {
        return isset($this->questions[$id]);
    }

    private static function readQuestion(string $id, mixed $fields): RuleQuestion
    {
        $what = \sprintf('The question "%s"', $id);

        if (!\is_array($fields)) {
            throw InvalidRulesQuiz::because(\sprintf('%s is not a list of keys.', $what));
        }

        self::refuseUnknown($fields, self::QUESTION_KEYS, $what);
        $prompt = self::string($fields, 'prompt', $what);
        $mandatory = $fields['mandatory'] ?? false;

        if (!\is_bool($mandatory)) {
            throw InvalidRulesQuiz::because(\sprintf('%s is mandatory or not: true or false.', $what));
        }

        try {
            $question = \array_key_exists('truth', $fields)
                ? self::trueOrFalse($id, $prompt, $fields, $what)
                : self::choices($id, $prompt, $fields, $what);
        } catch (InvalidQuiz $invalidQuiz) {
            throw InvalidRulesQuiz::because($invalidQuiz->getMessage(), $invalidQuiz);
        }

        $section = $fields['section'] ?? null;

        if (null !== $section && !\is_string($section)) {
            throw InvalidRulesQuiz::because(\sprintf('The section of %s is an identifier.', lcfirst($what)));
        }

        return new RuleQuestion($question, self::string($fields, 'topic', $what), self::string($fields, 'explanation', $what), $section, $mandatory);
    }

    /**
     * @param array<mixed> $fields
     */
    private static function trueOrFalse(string $id, string $prompt, array $fields, string $what): SingleChoiceQuestion
    {
        if (\array_key_exists('choices', $fields) || \array_key_exists('correct', $fields)) {
            throw InvalidRulesQuiz::because(\sprintf('%s takes "truth", or "choices" and "correct", not both.', $what));
        }

        if (!\is_bool($fields['truth'])) {
            throw InvalidRulesQuiz::because(\sprintf('The truth of %s is true or false.', lcfirst($what)));
        }

        return SingleChoiceQuestion::trueOrFalse(
            $id,
            $prompt,
            $fields['truth'],
            trueLabel: \array_key_exists('true_label', $fields) ? self::string($fields, 'true_label', $what) : 'True',
            falseLabel: \array_key_exists('false_label', $fields) ? self::string($fields, 'false_label', $what) : 'False',
        );
    }

    /**
     * @param array<mixed> $fields
     */
    private static function choices(string $id, string $prompt, array $fields, string $what): SingleChoiceQuestion|MultipleChoiceQuestion
    {
        if (\array_key_exists('true_label', $fields) || \array_key_exists('false_label', $fields)) {
            throw InvalidRulesQuiz::because(\sprintf('%s takes labels of true and false only with "truth".', $what));
        }

        $listed = $fields['choices'] ?? null;

        if (!\is_array($listed)) {
            throw InvalidRulesQuiz::because(\sprintf('%s has "choices", a list of identifiers and labels, or "truth".', $what));
        }

        $choices = [];

        foreach ($listed as $choice => $label) {
            if (!\is_string($label)) {
                throw InvalidRulesQuiz::because(\sprintf('The label of the choice "%s" of %s is text.', $choice, lcfirst($what)));
            }

            $choices[] = new Choice((string) $choice, $label);
        }

        $correct = $fields['correct'] ?? null;

        if (\is_string($correct)) {
            return new SingleChoiceQuestion($id, $prompt, $choices, $correct);
        }

        if (!\is_array($correct) || !array_is_list($correct) || [] !== array_filter($correct, static fn (mixed $one): bool => !\is_string($one))) {
            throw InvalidRulesQuiz::because(\sprintf('The right choice of %s is an identifier, or a list of them.', lcfirst($what)));
        }

        /** @var list<string> $correct */
        return new MultipleChoiceQuestion($id, $prompt, $choices, $correct);
    }

    /**
     * @param array<mixed> $fields
     */
    private static function string(array $fields, string $key, string $what): string
    {
        $value = $fields[$key] ?? null;

        if (!\is_string($value)) {
            throw InvalidRulesQuiz::because(\sprintf('%s has "%s", a text.', $what, $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $fields
     */
    private static function integer(array $fields, string $key, string $id): int
    {
        $value = $fields[$key] ?? null;

        if (!\is_int($value)) {
            throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" has "%s", an integer.', $id, $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $fields
     * @param list<string> $known
     */
    private static function refuseUnknown(array $fields, array $known, string $what): void
    {
        $unknown = array_diff(array_map(strval(...), array_keys($fields)), $known);

        if ([] !== $unknown) {
            throw InvalidRulesQuiz::because(\sprintf('%s has an unknown key "%s"; it takes "%s".', $what, reset($unknown), implode('", "', $known)));
        }
    }
}

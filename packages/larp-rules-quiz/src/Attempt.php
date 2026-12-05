<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use DateTimeImmutable;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;

/**
 * One attempt at a rules quiz: the questions drawn, in the order they are asked, and whether each answer was right.
 *
 * It keeps whether an answer was right, never the answer itself. It copies the pass mark and the mandatory questions
 * of the quiz when it begins, so that its result does not change with the quiz.
 */
final readonly class Attempt
{
    /**
     * @param list<string>        $questions
     * @param list<string>        $mandatory
     * @param array<string, bool> $answers   the questions answered so far, in order, and whether each answer was right
     */
    private function __construct(
        public int $number,
        public string $rulesVersion,
        public array $questions,
        public array $mandatory,
        public int $passMark,
        public array $answers,
        public DateTimeImmutable $startedAt,
        public ?DateTimeImmutable $finishedAt,
    ) {
    }

    /**
     * @param list<string> $questions
     *
     * @throws InvalidRulesQuiz
     */
    public static function begin(int $number, RulesQuiz $quiz, array $questions, DateTimeImmutable $at): self
    {
        if ($number < 1) {
            throw InvalidRulesQuiz::because(\sprintf('The number of an attempt starts at 1; %d is not one.', $number));
        }

        if (\count($questions) !== $quiz->draw || \count(array_unique($questions)) !== $quiz->draw) {
            throw InvalidRulesQuiz::because(\sprintf('An attempt at the rules quiz "%s" asks %d different questions.', $quiz->id, $quiz->draw));
        }

        foreach ($questions as $question) {
            $quiz->question($question);
        }

        $mandatory = array_values(array_intersect($questions, $quiz->mandatory));

        if (\count($mandatory) !== \count($quiz->mandatory)) {
            throw InvalidRulesQuiz::because(\sprintf('An attempt at the rules quiz "%s" asks each of its mandatory questions.', $quiz->id));
        }

        return new self($number, $quiz->rulesVersion, $questions, $mandatory, $quiz->passMark, [], $at, null);
    }

    /**
     * Reads an attempt as a store keeps it, the reverse of `toArray()`.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidRulesQuiz
     */
    public static function fromArray(array $stored): self
    {
        $number = $stored['number'] ?? null;
        $rulesVersion = $stored['rules_version'] ?? null;
        $questions = $stored['questions'] ?? null;
        $mandatory = $stored['mandatory'] ?? null;
        $passMark = $stored['pass_mark'] ?? null;
        $answers = $stored['answers'] ?? null;
        $startedAt = $stored['started_at'] ?? null;
        $finishedAt = $stored['finished_at'] ?? null;

        if (!\is_int($number) || $number < 1 || !\is_string($rulesVersion) || !\is_int($passMark)
            || !\is_string($startedAt) || (null !== $finishedAt && !\is_string($finishedAt))
            || !self::isListOfIdentifiers($questions) || !self::isListOfIdentifiers($mandatory) || !\is_array($answers)) {
            throw InvalidRulesQuiz::because('A stored attempt has a number, a version of the rules, its questions, its mandatory ones, a pass mark, its answers and when it started.');
        }

        Identifier::check($rulesVersion, 'version of the rules');
        $count = \count($questions);

        if (0 === $count || $count > RulesQuiz::MOST_DRAWN || \count(array_unique($questions)) !== $count
            || [] !== array_diff($mandatory, $questions) || $passMark < 1 || $passMark > $count) {
            throw InvalidRulesQuiz::because('A stored attempt asks 1 to 100 different questions, its mandatory ones among them, and passes on 1 to all of them.');
        }

        $read = [];
        $position = 0;

        foreach ($answers as $question => $right) {
            if (($questions[$position] ?? null) !== (string) $question || !\is_bool($right)) {
                throw InvalidRulesQuiz::because('The answers of a stored attempt follow its questions, each right or wrong.');
            }

            $read[(string) $question] = $right;
            ++$position;
        }

        $finished = null === $finishedAt ? null : self::time($finishedAt);

        if (($position === $count) !== $finished instanceof DateTimeImmutable) {
            throw InvalidRulesQuiz::because('A stored attempt is finished when, and only when, every question is answered.');
        }

        return new self($number, $rulesVersion, $questions, $mandatory, $passMark, $read, self::time($startedAt), $finished);
    }

    /**
     * @return array{number: int, rules_version: string, questions: list<string>, mandatory: list<string>, pass_mark: int, answers: array<string, bool>, started_at: string, finished_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'rules_version' => $this->rulesVersion,
            'questions' => $this->questions,
            'mandatory' => $this->mandatory,
            'pass_mark' => $this->passMark,
            'answers' => $this->answers,
            'started_at' => $this->startedAt->format(DateTimeImmutable::RFC3339_EXTENDED),
            'finished_at' => $this->finishedAt?->format(DateTimeImmutable::RFC3339_EXTENDED),
        ];
    }

    /**
     * The question to answer now, or null once the attempt is finished.
     */
    public function current(): ?string
    {
        return $this->questions[\count($this->answers)] ?? null;
    }

    /**
     * The question to answer now.
     *
     * @throws InvalidRulesQuiz when the attempt is finished
     */
    public function asking(): string
    {
        return $this->current() ?? throw InvalidRulesQuiz::because(\sprintf('The attempt %d is finished.', $this->number));
    }

    public function isFinished(): bool
    {
        return $this->finishedAt instanceof DateTimeImmutable;
    }

    /**
     * The attempt once the current question is answered; the last answer finishes it.
     *
     * @throws InvalidRulesQuiz when the attempt is finished already
     */
    public function answer(bool $right, DateTimeImmutable $at): self
    {
        $question = $this->asking();
        $answers = $this->answers;
        $answers[$question] = $right;

        return new self(
            $this->number,
            $this->rulesVersion,
            $this->questions,
            $this->mandatory,
            $this->passMark,
            $answers,
            $this->startedAt,
            \count($answers) === \count($this->questions) ? $at : null,
        );
    }

    /**
     * The result, once the attempt is finished.
     */
    public function result(): ?Result
    {
        if (!$this->isFinished()) {
            return null;
        }

        $missed = array_keys(array_filter($this->answers, static fn (bool $right): bool => !$right));
        $missed = array_map(strval(...), $missed);

        $missedMandatory = array_values(array_intersect($missed, $this->mandatory));
        $right = \count($this->answers) - \count($missed);

        return new Result(
            $right >= $this->passMark && [] === $missedMandatory ? Outcome::Passed : Outcome::Retake,
            $right,
            \count($this->questions),
            $this->passMark,
            $missed,
            $missedMandatory,
        );
    }

    /**
     * @phpstan-assert-if-true list<string> $value
     */
    private static function isListOfIdentifiers(mixed $value): bool
    {
        if (!\is_array($value) || !array_is_list($value)) {
            return false;
        }

        foreach ($value as $one) {
            if (!\is_string($one)) {
                return false;
            }

            Identifier::check($one, 'question');
        }

        return true;
    }

    private static function time(string $value): DateTimeImmutable
    {
        $time = DateTimeImmutable::createFromFormat(DateTimeImmutable::RFC3339_EXTENDED, $value);

        if (false === $time) {
            throw InvalidRulesQuiz::because('A stored time is written in RFC 3339 with milliseconds.');
        }

        return $time;
    }
}

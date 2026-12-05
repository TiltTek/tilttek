<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use DateTimeImmutable;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;

/**
 * What the library keeps of one participant in one rules quiz: the topics they met, their current or last attempt,
 * how many attempts they began, and their latest pass. Each change gives a new progress one version later, which the
 * store saves only over the version it came from.
 */
final readonly class Progress
{
    private function __construct(
        public string $quiz,
        public string $participant,
        public Memory $memory,
        public ?Attempt $attempt,
        public int $attempts,
        public ?Pass $pass,
        public int $version,
    ) {
    }

    /**
     * The progress of a participant who has not begun the quiz yet, at version 0.
     *
     * @throws InvalidRulesQuiz
     */
    public static function none(string $quiz, string $participant): self
    {
        return new self(Identifier::check($quiz, 'rules quiz'), Identifier::check($participant, 'participant'), Memory::empty(), null, 0, null, 0);
    }

    /**
     * Reads a progress as a store keeps it, the reverse of `toArray()`.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidRulesQuiz
     */
    public static function fromArray(array $stored): self
    {
        $quiz = $stored['quiz'] ?? null;
        $participant = $stored['participant'] ?? null;
        $memory = $stored['memory'] ?? [];
        $attempt = $stored['attempt'] ?? null;
        $attempts = $stored['attempts'] ?? null;
        $pass = $stored['pass'] ?? null;
        $version = $stored['version'] ?? null;

        if (!\is_string($quiz) || !\is_string($participant) || !\is_array($memory) || (null !== $attempt && !\is_array($attempt))
            || !\is_int($attempts) || !\is_int($version) || $version < 1 || (null !== $pass && !\is_array($pass))) {
            throw InvalidRulesQuiz::because('A stored progress has a quiz, a participant, a memory, a count of attempts and a version from 1.');
        }

        $read = null === $attempt ? null : Attempt::fromArray($attempt);

        if ($attempts !== ($read->number ?? 0)) {
            throw InvalidRulesQuiz::because('The count of attempts of a stored progress is the number of its attempt.');
        }

        return new self(
            Identifier::check($quiz, 'rules quiz'),
            Identifier::check($participant, 'participant'),
            Memory::fromArray($memory),
            $read,
            $attempts,
            null === $pass ? null : self::pass($pass, $attempts),
            $version,
        );
    }

    /**
     * @return array{quiz: string, participant: string, memory: array<string, string>, attempt: ?array<string, mixed>, attempts: int, pass: ?array{rules_version: string, attempt: int, at: string}, version: int}
     */
    public function toArray(): array
    {
        return [
            'quiz' => $this->quiz,
            'participant' => $this->participant,
            'memory' => $this->memory->toArray(),
            'attempt' => $this->attempt?->toArray(),
            'attempts' => $this->attempts,
            'pass' => $this->pass instanceof Pass ? [
                'rules_version' => $this->pass->rulesVersion,
                'attempt' => $this->pass->attempt,
                'at' => $this->pass->at->format(DateTimeImmutable::RFC3339_EXTENDED),
            ] : null,
            'version' => $this->version,
        ];
    }

    /**
     * The attempt under way, or null when none is: never begun, or the last one finished.
     */
    public function open(): ?Attempt
    {
        return true === $this->attempt?->isFinished() ? null : $this->attempt;
    }

    /**
     * The progress once a new attempt begins; it takes the place of an attempt left unfinished, which counts for nothing.
     */
    public function begin(Attempt $attempt): self
    {
        if ($attempt->number !== $this->attempts + 1) {
            throw InvalidRulesQuiz::because(\sprintf('The next attempt of "%s" is number %d, not %d.', $this->participant, $this->attempts + 1, $attempt->number));
        }

        return new self($this->quiz, $this->participant, $this->memory, $attempt, $attempt->number, $this->pass, $this->version + 1);
    }

    /**
     * The progress once the current question is answered: the topic is remembered, and a pass recorded when the
     * answer finishes a passing attempt.
     *
     * @throws InvalidRulesQuiz when no attempt is under way
     */
    public function answer(string $topic, bool $right, DateTimeImmutable $at): self
    {
        $attempt = $this->open() ?? throw InvalidRulesQuiz::because(\sprintf('"%s" has no attempt under way.', $this->participant));
        $attempt = $attempt->answer($right, $at);

        $pass = true === $attempt->result()?->passed() ? new Pass($attempt->rulesVersion, $attempt->number, $at) : $this->pass;

        return new self($this->quiz, $this->participant, $this->memory->with($topic, $right), $attempt, $this->attempts, $pass, $this->version + 1);
    }

    /**
     * @param array<mixed> $pass
     */
    private static function pass(array $pass, int $attempts): Pass
    {
        $rulesVersion = $pass['rules_version'] ?? null;
        $attempt = $pass['attempt'] ?? null;
        $at = $pass['at'] ?? null;

        if (!\is_string($rulesVersion) || !\is_int($attempt) || $attempt < 1 || $attempt > $attempts || !\is_string($at)) {
            throw InvalidRulesQuiz::because('A stored pass has a version of the rules, one of the attempts and a time.');
        }

        $time = DateTimeImmutable::createFromFormat(DateTimeImmutable::RFC3339_EXTENDED, $at);

        if (false === $time) {
            throw InvalidRulesQuiz::because('A stored time is written in RFC 3339 with milliseconds.');
        }

        return new Pass(Identifier::check($rulesVersion, 'version of the rules'), $attempt, $time);
    }
}

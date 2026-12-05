<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Store;

use Override;
use Tilttek\LarpRulesQuiz\Contract\RulesQuizCatalogInterface;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuiz;

/**
 * The rules quizzes held in memory, built once at warm-up from objects or from a configuration.
 */
final readonly class InMemoryRulesQuizCatalog implements RulesQuizCatalogInterface
{
    /** @var array<string, RulesQuiz> */
    private array $quizzes;

    /**
     * @throws InvalidRulesQuiz when two quizzes share an identifier
     */
    public function __construct(RulesQuiz ...$quizzes)
    {
        $indexed = [];

        foreach ($quizzes as $quiz) {
            if (isset($indexed[$quiz->id])) {
                throw InvalidRulesQuiz::because(\sprintf('The catalog holds the rules quiz "%s" twice.', $quiz->id));
            }

            $indexed[$quiz->id] = $quiz;
        }

        $this->quizzes = $indexed;
    }

    /**
     * Reads quizzes as a configuration holds them, each under its identifier, as `RulesQuiz::fromArray()` reads one.
     *
     * @param array<mixed> $definitions
     *
     * @throws InvalidRulesQuiz
     */
    public static function fromArray(array $definitions): self
    {
        $quizzes = [];

        foreach ($definitions as $id => $definition) {
            if (!\is_array($definition)) {
                throw InvalidRulesQuiz::because(\sprintf('The rules quiz "%s" is not a list of keys.', $id));
            }

            $quizzes[] = RulesQuiz::fromArray((string) $id, $definition);
        }

        return new self(...$quizzes);
    }

    #[Override]
    public function find(string $quiz): ?RulesQuiz
    {
        return $this->quizzes[$quiz] ?? null;
    }
}

<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Contract;

use Tilttek\LarpRulesQuiz\Exception\RulesQuizConflict;
use Tilttek\LarpRulesQuiz\Progress;

/**
 * Where the progress of each participant in each rules quiz lives.
 */
interface ProgressStoreInterface
{
    /**
     * The stored progress, or null when the participant never began the quiz.
     */
    public function find(string $quiz, string $participant): ?Progress;

    /**
     * Stores the progress over the version it came from, one less than its own: a new progress at version 1 when
     * nothing is stored yet.
     *
     * @throws RulesQuizConflict when the stored version is another one
     */
    public function save(Progress $progress): void;

    /**
     * Forgets everything of the participant in every quiz, and tells how many progresses were erased.
     */
    public function eraseParticipant(string $participant): int;
}
